<?php

namespace App\Support\Identity;

use App\Enums\KycStatus;
use App\Enums\Permission;
use App\Models\KycCheck;
use App\Models\KycFile;
use App\Models\User;
use App\Notifications\KycUpdated;
use App\Support\Auditor;
use App\Support\Exchange\Reputation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Identity checks (FR-112, D-23). People submit a selfie, an identity
 * document and a proof of address (a firm adds its registration); a KYC
 * officer compares them by eye and decides. Everything is off until
 * Settings → Identity checks turns it on, after the DPIA (T-32).
 */
class Kyc
{
    public function __construct(private Auditor $auditor) {}

    public static function open(): bool
    {
        return (bool) setting('kyc.open');
    }

    /** Whether publishing needs a verified identity right now. */
    public static function enforced(): bool
    {
        return self::open() && (bool) setting('kyc.enforce');
    }

    /** Stops an action that needs a verified identity (listings, profiles, paid work), when enforced. */
    public static function ensureVerified(User $user, string $field, string $what): void
    {
        if (self::enforced() && ! $user->identity_verified_at) {
            throw ValidationException::withMessages([$field => __('Verify your identity before you :what. It takes a few minutes: Dashboard → Verify your identity.', ['what' => $what])]);
        }
    }

    public static function latest(User $user): ?KycCheck
    {
        return $user->kycChecks()->latest('id')->first();
    }

    /**
     * @param  array{kind: string, legal_name: string, id_type: string, id_expires_on: ?string, address_type: string, address_dated: ?string, company_name?: ?string, registration_number?: ?string, licence_number?: ?string}  $data
     * @param  array<string, UploadedFile>  $files  selfie, identity, address, registration (companies)
     */
    public function submit(User $user, array $data, array $files): KycCheck
    {
        if (! self::open()) {
            throw ValidationException::withMessages(['kyc' => __('Identity checks are not open yet.')]);
        }
        $latest = self::latest($user);
        if ($latest?->status === KycStatus::Pending) {
            throw ValidationException::withMessages(['kyc' => __('Your check is being reviewed. You can send a new one once it is decided.')]);
        }
        $expires = filled($data['id_expires_on'] ?? null) ? Carbon::parse($data['id_expires_on']) : null;
        if ($expires && $expires->isBefore(today())) {
            throw ValidationException::withMessages(['idExpiresOn' => __('This document has expired. Use one that is still valid.')]);
        }
        $dated = filled($data['address_dated'] ?? null) ? Carbon::parse($data['address_dated']) : null;
        if (! $dated || $dated->isAfter(today()) || $dated->isBefore(today()->subMonths(3))) {
            throw ValidationException::withMessages(['addressDated' => __('The proof of address must be dated within the last three months.')]);
        }
        $required = ['selfie', 'identity', 'address', ...($data['kind'] === 'company' ? ['registration'] : [])];
        foreach ($required as $kind) {
            if (! ($files[$kind] ?? null) instanceof UploadedFile) {
                throw ValidationException::withMessages([$kind => __('Add the :file.', ['file' => strtolower(__(KycCheck::FILE_KINDS[$kind]))])]);
            }
        }

        return DB::transaction(function () use ($user, $data, $files, $required, $expires, $dated) {
            $check = $user->kycChecks()->create([
                'kind' => $data['kind'] === 'company' ? 'company' : 'person', 'status' => KycStatus::Pending,
                'legal_name' => trim($data['legal_name']), 'id_type' => $data['id_type'], 'id_expires_on' => $expires?->toDateString(),
                'address_type' => $data['address_type'], 'address_dated' => $dated->toDateString(),
                'company_name' => $data['kind'] === 'company' ? trim((string) ($data['company_name'] ?? '')) ?: null : null,
                'registration_number' => $data['kind'] === 'company' ? trim((string) ($data['registration_number'] ?? '')) ?: null : null,
                'licence_number' => trim((string) ($data['licence_number'] ?? '')) ?: null,
                'submitted_at' => now(),
            ]);
            foreach ($required as $kind) {
                KycFile::store($check, $kind, $files[$kind]);
            }
            $this->auditor->record('kyc.submitted', $check, ['kind' => $check->kind], actor: $user);
            foreach (self::officers() as $officer) {
                if ($officer->id !== $user->id) {
                    $officer->notify(new KycUpdated($check, 'submitted', forTeam: true));
                }
            }

            return $check;
        });
    }

    public function skip(User $user): void
    {
        $user->forceFill(['kyc_skipped_at' => now()])->save();
    }

    /** A KYC officer's decision: verified, rejected or more_info, with a reason the person sees unless verified. */
    public function decide(User $officer, KycCheck $check, string $outcome, ?string $reason): KycCheck
    {
        if (! $officer->can(Permission::KycDecide->value) || $check->user_id === $officer->id) {
            throw new AuthorizationException;
        }
        if ($check->status !== KycStatus::Pending) {
            throw ValidationException::withMessages(['decision' => __('This check has already been decided.')]);
        }
        $status = match ($outcome) {
            'verified' => KycStatus::Verified, 'rejected' => KycStatus::Rejected, 'more_info' => KycStatus::MoreInfo,
            default => throw ValidationException::withMessages(['decision' => __('Choose a decision.')]),
        };
        $reason = trim((string) $reason);
        if ($status !== KycStatus::Verified && mb_strlen($reason) < 10) {
            throw ValidationException::withMessages(['reason' => __('Tell them what to fix, in at least 10 characters: they see this.')]);
        }

        return DB::transaction(function () use ($officer, $check, $status, $reason) {
            $check->update(['status' => $status, 'decided_at' => now(), 'decided_by' => $officer->id, 'reason' => $reason ?: null]);
            $user = $check->user;
            if ($status === KycStatus::Verified) {
                $user->forceFill(['identity_verified_at' => now()])->save();
                Reputation::forget($user); // the level badge (FR-113)
                // An earlier verified check is replaced: its files go at the next prune.
                $user->kycChecks()->where('id', '!=', $check->id)->where('status', KycStatus::Verified->value)
                    ->update(['status' => KycStatus::Expired->value, 'decided_at' => now(), 'reason' => __('Replaced by a newer check.')]);
            }
            $this->auditor->record('kyc.decided', $check, ['outcome' => $status->value]);
            if (! $user->trashed()) {
                $user->notify(new KycUpdated($check, $status->value));
            }

            return $check;
        });
    }

    /**
     * Daily: remind people whose document runs out soon, and when it has run
     * out, mark the check expired and the account unverified. @return array{reminded: int, expired: int}
     */
    public function expiries(): array
    {
        $counts = ['reminded' => 0, 'expired' => 0];
        KycCheck::where('status', KycStatus::Verified->value)->whereNotNull('id_expires_on')->with('user')->each(function (KycCheck $check) use (&$counts) {
            if ($check->id_expires_on->isBefore(today())) {
                $check->update(['status' => KycStatus::Expired, 'reason' => __('The identity document expired on ').$check->id_expires_on->apxDate().'.']);
                $check->user?->forceFill(['identity_verified_at' => null])->save();
                Reputation::forget($check->user);
                $check->user?->notify(new KycUpdated($check, 'expired'));
                $counts['expired']++;
            } elseif (! $check->expiry_reminded_at && $check->id_expires_on->isBefore(today()->addDays((int) setting('kyc.expiry_reminder_days', 30)))) {
                $check->update(['expiry_reminded_at' => now()]);
                $check->user?->notify(new KycUpdated($check, 'expiring'));
                $counts['reminded']++;
            }
        });

        return $counts;
    }

    /** Retention: files of rejected, more-information, expired or replaced checks are deleted after the set days. */
    public function pruneFiles(): int
    {
        $count = 0;
        KycCheck::whereIn('status', [KycStatus::Rejected->value, KycStatus::MoreInfo->value, KycStatus::Expired->value])
            ->whereNull('files_deleted_at')->where('decided_at', '<', now()->subDays((int) setting('retention.kyc_rejected_days', 90)))
            ->each(function (KycCheck $check) use (&$count) {
                $check->files->each->delete();
                $check->update(['files_deleted_at' => now()]);
                $count++;
            });

        return $count;
    }

    /** Account erasure: every check and file goes. */
    public function forget(User $user): void
    {
        $user->kycChecks()->with('files')->get()->each(function (KycCheck $check) {
            $check->files->each->delete();
            $check->delete();
        });
    }

    public static function officers()
    {
        try {
            return User::permission(Permission::KycDecide->value)->whereNull('suspended_at')->get();
        } catch (PermissionDoesNotExist) {
            return collect();
        }
    }
}
