<?php

namespace App\Models;

use App\Enums\Region;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Canonical Uganda district (FR-22), top of the location tree (D-14).
 * Nothing stores a district as free text.
 */
#[Fillable(['source_id', 'slug', 'name', 'region', 'latitude', 'longitude'])]
class District extends Model
{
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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
