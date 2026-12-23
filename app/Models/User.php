<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\Scope;
use App\Support\Files\Disks;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'payout_details'])]
class User extends Authenticatable implements HasMedia, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithMedia, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    /** A profile photo, stored as WebP (App\Support\WebpImage) and shown round. Removed with the account. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')->singleFile()->useDisk(Disks::public())->acceptsMimeTypes(['image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 160, 160)->format('webp')->nonQueued();
    }

    /** The profile photo at 160 × 160, or null (initials are shown instead). */
    /** Expert and company profiles the user keeps (FR-50, FR-51): at most one of each kind. */
    /** Identity checks (FR-112), newest last. */
    public function kycChecks(): HasMany
    {
        return $this->hasMany(KycCheck::class);
    }

    /** Listings the person owns. */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'owner_id');
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    public function avatarUrl(): ?string
    {
        $media = $this->relationLoaded('media') ? $this->media->firstWhere('collection_name', 'avatar') : $this->getFirstMedia('avatar');

        return $media?->getUrl('thumb');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'identity_verified_at' => 'datetime', 'kyc_skipped_at' => 'datetime',
            'suspended_at' => 'datetime',
            'sms_consented_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Background list exports (T-15). */
    public function exports(): HasMany
    {
        return $this->hasMany(Export::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function roleRequests(): HasMany
    {
        return $this->hasMany(RoleRequest::class);
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }

    /** People who joined with Google or X have no password until they set one. */
    /** Whether updates may go to this person by text (FR-130): a number, and their agreement. */
    public function textable(): bool
    {
        return filled($this->phone) && $this->sms_consented_at !== null;
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    /**
     * How far a permission reaches for this user (D-09): every record, only
     * their own, or not at all. `$key` is `resource.ability`, e.g. `listings.update`.
     */
    public function grant(string $key): ?Scope
    {
        return match (true) {
            $this->can($key) => Scope::All,
            $this->can("{$key}.own") => Scope::Own,
            default => null,
        };
    }

    /** Whether the user may act on this record: everyone's with an `all` grant, their own with `own`. */
    public function mayOn(string $key, Model $record, string $ownerKey = 'user_id'): bool
    {
        return match ($this->grant($key)) {
            Scope::All => true,
            Scope::Own => (int) $record->getAttribute($ownerKey) === (int) $this->getKey(),
            null => false,
        };
    }

    /** Team members see the team's queues and must sign in with a password (D-18). */
    public function isTeamMember(): bool
    {
        return $this->can(Permission::TeamMember->value);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin->value);
    }
}
