<?php

namespace App\Models;

use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** A mine in the register (FR-47). Public only with the owner's recorded consent. */
class Mine extends Model
{
    use SoftDeletes;

    #[Translatable]
    public const METHODS = ['letter' => 'Signed letter', 'email' => 'Email', 'in-person' => 'In person, witnessed', 'phone' => 'Phone call, noted'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['show_operator' => 'boolean', 'show_coordinates' => 'boolean', 'consent_on' => 'date', 'consent_withdrawn_at' => 'datetime',
            'published_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float'];
    }

    protected static function booted(): void
    {
        static::creating(function (Mine $mine) {
            $base = Str::slug($mine->name) ?: 'mine';
            $slug = $base;
            for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
            $mine->slug = $slug;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereNotNull('published_at')->whereNull('consent_withdrawn_at')->whereNotNull('consent_on');
    }

    public function isPublic(): bool
    {
        return $this->published_at !== null && $this->consent_on !== null && $this->consent_withdrawn_at === null;
    }

    public function hasConsent(): bool
    {
        return $this->consent_on !== null && filled($this->consent_by) && filled($this->consent_method) && $this->consent_withdrawn_at === null;
    }

    public function publicOperator(): ?string
    {
        return $this->show_operator ? $this->operator : null;
    }

    /** @return array{0: float, 1: float}|null exact coordinates, only with consent */
    public function publicCoordinates(): ?array
    {
        return $this->show_coordinates && $this->latitude !== null && $this->longitude !== null ? [$this->latitude, $this->longitude] : null;
    }
}
