<?php

namespace App\Models;

use App\Support\HomeContent;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A cited point on the atlas map's geology layers (FR-24): an occurrence or a deposit. */
class GeoFeature extends Model
{
    #[Translatable]
    public const LAYERS = ['occurrence' => 'Mineral occurrences', 'deposit' => 'Deposits'];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => HomeContent::forgetAtlas());
        static::deleted(fn () => HomeContent::forgetAtlas());
    }

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'source_date' => 'date', 'published' => 'boolean'];
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /** What the map shows for it. */
    public function toMap(): array
    {
        return [
            'layer' => $this->layer, 'name' => $this->name, 'lat' => $this->latitude, 'lng' => $this->longitude,
            'commodity' => $this->mineral?->name ?? $this->commodity, 'url' => $this->mineral?->published ? route('atlas.show', $this->mineral->slug) : null,
            'district' => $this->district?->name, 'kind' => $this->kind, 'grade' => $this->grade, 'resource' => $this->resource,
            'source' => $this->source.', '.$this->source_date->apxDate(),
        ];
    }
}
