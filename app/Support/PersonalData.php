<?php

namespace App\Support;

use App\Models\Consultation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Export, anonymisation and erasure of a person's data (docs/06-privacy.md).
 * Used by the account page (Download my data, Delete my account) and by the
 * apx:prune-personal-data retention command.
 */
class PersonalData
{
    public const DELETED_NAME = 'Deleted user';

    public const REMOVED_DETAILS = "[removed at the user's request]";

    public function __construct(private Auditor $auditor) {}

    /** Everything we hold about the user, for the access / portability right. */
    public function export(User $user): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            // attributesToArray() leaves out the model's hidden fields
            // (password, remember_token, two-factor secret and recovery codes).
            'profile' => $user->attributesToArray(),
            'roles' => $user->getRoleNames()->values()->all(),
            'connected_sign_in' => $user->socialAccounts()->get(['provider', 'email', 'last_used_at', 'created_at'])->toArray(),
            'consultations' => Consultation::withTrashed()->where('user_id', $user->id)->orderBy('id')->get()->toArray(),
            'audit_log' => DB::table('audit_logs')->where('actor_id', $user->id)->orderBy('id')->get()
                ->map(fn ($row) => ['meta' => json_decode((string) $row->meta, true)] + (array) $row)
                ->all(),
        ];
    }

    /**
     * Anonymise consultations in place: the request stays for counts, the
     * person behind it does not. Returns the number of rows changed.
     */
    public function anonymiseConsultations(Builder $query): int
    {
        $count = 0;

        (clone $query)->where('email', 'not like', 'deleted-%@invalid')
            ->select('id')->chunkById(500, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $count += Consultation::withTrashed()->whereKey($row->id)->update([
                        'name' => self::DELETED_NAME,
                        'email' => "deleted-{$row->id}@invalid",
                        'details' => self::REMOVED_DETAILS,
                        'user_id' => null,
                    ]);
                }
            });

        return $count;
    }

    /**
     * Erase an account (hard delete: an erasure request, not D-10 archiving).
     * The audit row keeps only the old id and has no actor: no name or email.
     */
    public function erase(User $user, string $reason = 'user_request'): void
    {
        DB::transaction(function () use ($user, $reason) {
            $this->anonymiseConsultations(Consultation::withTrashed()->where('user_id', $user->id));

            $user->syncRoles([]);
            $user->syncPermissions([]);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->auditor->record('user.deleted', meta: ['user_id' => $user->id, 'reason' => $reason], system: true);

            $user->forceDelete(); // erasure, not the D-10 trash
        });
    }
}
