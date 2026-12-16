<?php

namespace App\Models;

use App\Support\HomeContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A mineral's price on one day (FR-30, FR-31), in USD per `unit` (a short form
 * from the "units" dropdown list) on a `basis` such as "99.99% Cu, LME cash". Entered in Dashboard → Prices; `sample`
 * rows came with the install and are labelled as samples on the site.
 */
#[Fillable(['mineral_id', 'amount', 'unit', 'basis', 'recorded_on', 'source', 'sample', 'created_by', 'updated_by'])]
class Price extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => HomeContent::forgetAtlas());
        static::deleted(fn () => HomeContent::forgetAtlas());
    }

    /** Stored as a plain date (Y-m-d) on every database, read as a Carbon date. */
    protected function recordedOn(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Carbon::parse($value)->startOfDay(),
            set: fn ($value) => $value === null ? null : Carbon::parse($value)->toDateString(),
        );
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function casts(): array
    {
        return ['amount' => 'float', 'sample' => 'boolean'];
    }
}
