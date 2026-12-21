<?php

namespace App\Support\Identity;

use App\Enums\KycStatus;
use App\Enums\Role;
use App\Models\KycCheck;
use App\Models\Listing;
use App\Models\User;
use App\Support\Strings\Translatable;

/**
 * Verification levels (FR-113, D-29 step B). A level is what a verified
 * identity check (FR-112) shows about the person, never a judgement of their
 * goods: individual, business, mineral producer (a licence number was checked),
 * equipment supplier or service provider. Badges name the level. Exchange
 * orders above the limit set for a level wait until the party is verified
 * further (Settings → Exchange).
 */
class Levels
{
    #[Translatable]
    public const LEVELS = [
        'producer' => 'Verified mineral producer',
        'supplier' => 'Verified equipment supplier',
        'provider' => 'Verified service provider',
        'business' => 'Verified business',
        'individual' => 'Verified individual',
    ];

    /** What each level is checked on: shown in Help and on the identity page. */
    #[Translatable]
    public const CHECKS = [
        'individual' => 'Selfie, identity document and proof of address',
        'business' => 'As individual, plus the company registration',
        'producer' => 'A verified check that names a mineral licence number',
        'supplier' => 'A verified check, and the Equipment supplier role',
        'provider' => 'A verified check, and a live expert or company profile',
    ];

    /** The person's level, or null when their identity is not verified. */
    public static function of(?User $user): ?string
    {
        if (! $user?->identity_verified_at) {
            return null;
        }
        $check = $user->relationLoaded('kycChecks') ? $user->kycChecks->where('status', KycStatus::Verified)->sortByDesc('id')->first()
            : KycCheck::where('user_id', $user->id)->where('status', KycStatus::Verified->value)->latest('id')->first();

        return match (true) {
            filled($check?->licence_number) => 'producer',
            $user->hasRole(Role::EquipmentSupplier->value) => 'supplier',
            $user->profiles()->published()->exists() => 'provider',
            $check?->kind === 'company' => 'business',
            default => 'individual',
        };
    }

    public static function label(?User $user): ?string
    {
        $level = self::of($user);

        return $level ? __(self::LEVELS[$level]) : null;
    }

    /**
     * The largest exchange order, in minor units of the default currency, this person may take part in; null = no limit.
     * Unverified people and verified individuals have limits from Settings → Exchange (0 = no limit); other levels have none.
     */
    public static function orderLimit(User $user): ?int
    {
        $major = match (self::of($user)) {
            null => (float) setting('exchange.limit_unverified'),
            'individual' => (float) setting('exchange.limit_individual'),
            default => 0.0,
        };

        return $major > 0 ? (int) round($major * 10 ** (Listing::CURRENCIES[setting('formats.currency')] ?? 2)) : null;
    }
}
