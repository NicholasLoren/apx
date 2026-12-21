<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A fixed-scope package of an offering (FR-12): scope bullets, indicative duration, and a price or "Quote". */
#[Fillable(['service_id', 'title', 'scope', 'duration', 'price_minor', 'currency', 'sort'])]
class ServicePackage extends Model
{
    protected function casts(): array
    {
        return ['scope' => 'array', 'price_minor' => 'integer'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** "From $4,500" or "Quote". */
    public function priceLabel(): string
    {
        return $this->price_minor === null || ! $this->currency ? __('Quote') : __('From ').Format::money($this->price_minor, $this->currency);
    }
}
