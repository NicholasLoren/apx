<?php

namespace App\Models;

use App\Support\Format;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a buyer in Uganda paid for a mineral (FR-35): in a currency, per unit,
 * at a place, on a day, with its source. Always labelled "Local buying price"
 * and shown apart from the international benchmark (`Price`), never in its
 * chart. Entered in Dashboard → Prices.
 */
#[Fillable(['mineral_id', 'price_minor', 'currency', 'unit', 'district_id', 'place', 'recorded_on', 'source', 'created_by', 'updated_by'])]
class LocalPrice extends Model
{
    /** Entries older than this drop off the atlas page; they stay in the dashboard. */
    public const SHOWN_FOR_MONTHS = 12;

    /** Stored as a plain date (Y-m-d) on every database, read as a Carbon date. */
    protected function recordedOn(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Carbon::parse($value)->startOfDay(),
            set: fn ($value) => $value === null ? null : Carbon::parse($value)->toDateString(),
        );
    }

    protected function casts(): array
    {
        return ['price_minor' => 'integer'];
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** "UGX 45,000 /kg". */
    public function shown(): string
    {
        return Format::money($this->price_minor, $this->currency).' /'.$this->unit;
    }

    /** "Kasese town, Kasese" or "Kasese". */
    public function location(): string
    {
        $district = $this->district?->name;

        return $this->place ? $this->place.($district && $district !== $this->place ? ', '.$district : '') : (string) $district;
    }

    /** The unit's label from the dropdown list, for the dashboard. */
    public function unitLabel(): string
    {
        return Lists::name('units', $this->unit) ?? $this->unit;
    }
}
