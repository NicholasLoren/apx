<?php

namespace App\Support\Marketplace;

use App\Enums\Permission;
use App\Models\Listing;
use App\Models\ListingCheck;
use App\Models\ListingType;
use App\Models\MineralGroup;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Lists\Lists;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Vetting levels (FR-46). Moderators record checks on a listing and can
 * withdraw them; admins set which checks each listing type and mineral group
 * needs. A listing shows each needed check as done (with date and who) or
 * not done yet; nothing is called vetted without naming the check.
 */
class Vetting
{
    public function __construct(private Auditor $auditor) {}

    /** @return list<string> kinds a listing needs, from its type and its minerals' groups */
    public static function required(Listing $listing): array
    {
        $listing->loadMissing('type', 'minerals.group');
        $kinds = array_merge(
            $listing->type?->required_checks ?? [],
            ...$listing->minerals->map(fn ($m) => $m->group?->required_checks ?? [])->all(),
        );

        return array_values(array_intersect(array_keys(ListingCheck::KINDS), array_unique($kinds)));
    }

    /**
     * What a listing shows: each needed or recorded check, with its state.
     *
     * @return list<array{kind: string, label: string, state: string, line: ?string, expires: ?Carbon, required: bool}>
     */
    public static function summary(Listing $listing): array
    {
        $required = self::required($listing);
        $checks = $listing->checks()->whereNull('withdrawn_at')->orderByDesc('checked_on')->get()->groupBy('kind');
        $rows = [];
        foreach (ListingCheck::KINDS as $kind => $label) {
            if ($kind === 'identity') {
                $at = $listing->owner?->identity_verified_at;
                if ($at || in_array('identity', $required, true)) {
                    $rows[] = ['kind' => $kind, 'label' => $label, 'state' => $at ? 'done' : 'missing', 'line' => $at ? 'by '.config('app.name').' on '.$at->apxDate() : null, 'expires' => null, 'required' => in_array('identity', $required, true)];
                }

                continue;
            }
            $check = $checks->get($kind)?->first();
            if (! $check && ! in_array($kind, $required, true)) {
                continue;
            }
            $rows[] = [
                'kind' => $kind, 'label' => $label,
                'state' => ! $check ? 'missing' : ($check->expired() ? 'expired' : 'done'),
                'line' => $check?->byLine(), 'expires' => $check?->expires_on, 'required' => in_array($kind, $required, true),
            ];
        }

        return $rows;
    }

    public function record(User $user, Listing $listing, array $data): ListingCheck
    {
        $this->allow($user, $listing);
        if (! in_array($data['kind'] ?? '', ListingCheck::RECORDED, true)) {
            throw ValidationException::withMessages(['checkKind' => __('Choose the check.')]);
        }
        $on = Carbon::parse($data['checked_on'] ?? 'now');
        if ($on->isAfter(today())) {
            throw ValidationException::withMessages(['checkedOn' => __('The date cannot be in the future.')]);
        }
        if (($data['checked_by'] ?? 'apxtract') !== 'apxtract' && blank($data['checker_name'] ?? null)) {
            throw ValidationException::withMessages(['checkerName' => __('Name the laboratory or inspector.')]);
        }
        $expires = filled($data['expires_on'] ?? null) ? Carbon::parse($data['expires_on']) : null;
        if ($expires && $expires->lte($on)) {
            throw ValidationException::withMessages(['expiresOn' => __('The expiry must be after the check date.')]);
        }
        $check = $listing->checks()->create([
            'kind' => $data['kind'], 'checked_by' => $data['checked_by'] ?? 'apxtract', 'checker_name' => trim((string) ($data['checker_name'] ?? '')) ?: null,
            'reference' => trim((string) ($data['reference'] ?? '')) ?: null, 'checked_on' => $on->toDateString(), 'expires_on' => $expires?->toDateString(),
            'note' => trim((string) ($data['note'] ?? '')) ?: null, 'recorded_by' => $user->id,
        ]);
        $this->auditor->record('listing.check_recorded', $listing, ['check' => $check->id, 'kind' => $check->kind, 'by' => $check->checked_by, 'name' => $check->checker_name]);

        return $check;
    }

    public function withdraw(User $user, ListingCheck $check, string $reason): void
    {
        $this->allow($user, $check->listing);
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['withdrawReason' => __('Say why, in at least 10 characters.')]);
        }
        $check->update(['withdrawn_at' => now(), 'withdrawn_reason' => trim($reason)]);
        $this->auditor->record('listing.check_withdrawn', $check->listing, ['check' => $check->id, 'kind' => $check->kind, 'reason' => trim($reason)]);
    }

    /** @param array<string, list<string>> $types slug => kinds; $groups likewise; $documents slug => document kinds (FR-49) */
    public function saveRules(User $user, array $types, array $groups, ?array $documents = null): void
    {
        if (! $user->can(Permission::SettingsLists->value)) {
            throw new AuthorizationException;
        }
        $clean = fn (array $kinds) => array_values(array_intersect(array_keys(ListingCheck::KINDS), $kinds)) ?: null;
        $docKinds = array_keys(Lists::names('document-kinds'));
        foreach (ListingType::all() as $t) {
            $t->forceFill(['required_checks' => $clean($types[$t->slug] ?? [])])->save();
            if ($documents !== null) {
                $t->forceFill(['required_documents' => array_values(array_intersect($docKinds, $documents[$t->slug] ?? [])) ?: null])->save();
            }
        }
        foreach (MineralGroup::all() as $g) {
            $g->forceFill(['required_checks' => $clean($groups[$g->slug] ?? [])])->save();
        }
        $this->auditor->record('vetting.rules_changed', null, ['types' => $types, 'groups' => $groups, 'documents' => $documents]);
    }

    private function allow(User $user, Listing $listing): void
    {
        if (! $user->can(Permission::ListingsModerate->value) || $listing->owner_id === $user->id) {
            throw new AuthorizationException;
        }
    }
}
