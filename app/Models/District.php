<?php

namespace App\Models;

use App\Enums\Region;
use App\Support\HomeContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Canonical Uganda district (FR-22), top of the location tree (D-14).
 * Nothing stores a district as free text.
 */
#[Fillable(['source_id', 'slug', 'name', 'region', 'latitude', 'longitude'])]
class District extends Model
{
    protected static function booted(): void
    {
        // The atlas cache holds district names and slugs (Mineral::toAtlas).
        static::saved(fn (District $d) => $d->wasChanged(['name', 'slug']) ? HomeContent::forgetAtlas() : null);
        static::deleted(fn () => HomeContent::forgetAtlas());
    }

    protected function casts(): array
    {
        return [
            'region' => Region::class,
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
        ];
    }

    public function counties(): HasMany
    {
        return $this->hasMany(County::class);
    }

    public function subCounties(): HasManyThrough
    {
        return $this->hasManyThrough(SubCounty::class, County::class);
    }

    /** Minerals recorded here (FR-22). */
    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class, 'mineral_district')->withPivot('note');
    }

    /** Listings located here (FR-22). */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Expert and company profiles that work in this district (FR-50). */
    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class, 'district_profile');
    }

    /** FR-47 */
    public function mines(): HasMany
    {
        return $this->hasMany(Mine::class);
    }
}
