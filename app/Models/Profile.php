<?php

namespace App\Models;

use App\Enums\ProfileStatus;
use App\Support\Files\Disks;
use App\Support\Lists\Lists;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * An expert or company profile in the professional network (FR-50, FR-51).
 * Changes go through App\Support\Network\Profiles. A person's photo is their
 * account photo; a company has a logo. Work samples are public PDFs.
 */
class Profile extends Model implements HasMedia
{
    use InteractsWithMedia, SoftDeletes;

    #[Translatable]
    public const KINDS = ['individual' => 'Professional', 'company' => 'Company', 'supplier' => 'Equipment supplier'];

    /** Kinds listed in the experts directory; suppliers have their own (FR-55). */
    public const EXPERT_KINDS = ['individual', 'company'];

    #[Translatable]
    public const AVAILABILITY = ['available' => 'Taking new work', 'limited' => 'Limited availability', 'unavailable' => 'Not taking new work'];

    #[Translatable]
    public const LANGUAGES = ['en' => 'English', 'sw' => 'Swahili', 'lg' => 'Luganda', 'fr' => 'French', 'ar' => 'Arabic', 'zh' => 'Chinese', 'rn' => 'Runyankole-Rukiga', 'ac' => 'Acholi', 'lu' => 'Lusoga', 'ln' => 'Lingala'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ProfileStatus::class,
            'disciplines' => 'array',
            'languages' => 'array',
            'links' => 'array',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'changed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Profile $profile) {
            $profile->slug ??= static::uniqueSlug($profile->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug(Str::limit($name, 60, '')) ?: 'expert';
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class, 'mineral_profile');
    }

    public function districts(): BelongsToMany
    {
        return $this->belongsToMany(District::class, 'district_profile');
    }

    /** A company's people (FR-51): accepted invitations only unless asked otherwise. */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class, 'company_members', 'company_id', 'member_id')
            ->withPivot('id', 'role', 'accepted_at', 'invited_by')->withTimestamps();
    }

    /** The companies a person belongs to. */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class, 'company_members', 'member_id', 'company_id')
            ->withPivot('id', 'role', 'accepted_at', 'invited_by')->withTimestamps();
    }

    /** FR-13: services this provider offers. */
    public function services(): HasMany
    {
        return $this->hasMany(ProviderService::class);
    }

    public function inquiries(): MorphMany
    {
        return $this->morphMany(Inquiry::class, 'subject');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', ProfileStatus::Published->value);
    }

    public function isPublic(): bool
    {
        return $this->status === ProfileStatus::Published && ! $this->trashed();
    }

    public function isCompany(): bool
    {
        return $this->kind !== 'individual'; // companies and suppliers: a logo, people, years in operation
    }

    public function takesWork(): bool
    {
        return $this->isPublic() && $this->availability !== 'unavailable';
    }

    /** The owner may change it and submit it: anything but in review. */
    public function editable(): bool
    {
        return $this->status !== ProfileStatus::Pending;
    }

    public function photoUrl(): ?string
    {
        if ($this->isCompany()) {
            $logo = $this->relationLoaded('media') ? $this->media->firstWhere('collection_name', 'logo') : $this->getFirstMedia('logo');

            return $logo?->getUrl();
        }

        return $this->owner?->avatarUrl();
    }

    /** @return list<string> */
    /** The dropdown list a profile's "disciplines" come from: equipment categories for a supplier (FR-55). */
    public function disciplineList(): string
    {
        return $this->isSupplier() ? 'equipment-categories' : 'experts';
    }

    public function isSupplier(): bool
    {
        return $this->kind === 'supplier';
    }

    public function scopeExperts(Builder $q): Builder
    {
        return $q->whereIn('kind', self::EXPERT_KINDS);
    }

    public function disciplineNames(): array
    {
        $names = Lists::names($this->disciplineList());

        return array_values(array_filter(array_map(fn ($s) => $names[$s] ?? null, $this->disciplines ?? [])));
    }

    /** @return list<string> */
    public function languageNames(): array
    {
        return array_values(array_filter(array_map(fn ($c) => isset(self::LANGUAGES[$c]) ? __(self::LANGUAGES[$c]) : null, $this->languages ?? [])));
    }

    public function availabilityLabel(): string
    {
        return __(self::AVAILABILITY[$this->availability] ?? self::AVAILABILITY['available']);
    }

    public function experienceLabel(): ?string
    {
        if ($this->years_experience === null) {
            return null;
        }
        $years = $this->years_experience.' '.Str::plural('year', $this->years_experience);

        return $this->isCompany() ? $years.__(' in operation') : $years.__(' of experience');
    }

    /** Where the profile is: the first district it covers. */
    public function placeLabel(): ?string
    {
        $districts = $this->relationLoaded('districts') ? $this->districts : $this->districts()->get();
        if ($districts->isEmpty()) {
            return null;
        }

        return $districts->count() > 2 ? $districts->first()->name.' and '.($districts->count() - 1).__(' more districts') : $districts->pluck('name')->join(' and ');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile()->useDisk(Disks::public())->acceptsMimeTypes(['image/webp']);
        $this->addMediaCollection('work')->useDisk(Disks::public())->acceptsMimeTypes(['application/pdf']);
    }

    public function workFiles()
    {
        return $this->relationLoaded('media') ? $this->media->where('collection_name', 'work')->values() : $this->getMedia('work');
    }
}
