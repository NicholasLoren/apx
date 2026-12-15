<?php

namespace App\Models;

use App\Support\HomeContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A mineral or commodity in the atlas (FR-20, FR-21), edited in Dashboard →
 * Atlas content, and the tag listings carry (FR-40). Hidden minerals stay
 * usable as tags but leave the public atlas.
 */
#[Fillable(['slug', 'name', 'formula', 'mineral_group_id', 'districts', 'resource', 'stage', 'summary', 'source', 'specimen', 'published', 'sort', 'updated_by'])]
class Mineral extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** Where a mineral stands, as shown on its atlas page. */
    public const STAGES = [
        'stated' => 'Resource stated',
        'grades' => 'Grades stated',
        'artisanal' => 'Artisanal and exploration',
        'exploration' => 'Exploration',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => HomeContent::forgetAtlas());
        static::deleted(fn () => HomeContent::forgetAtlas());
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(MineralGroup::class, 'mineral_group_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile()->useDisk('public')->acceptsMimeTypes(['image/webp']);
    }

    /** The uploaded photo, or null (the built-in specimen photo is used instead). */
    public function photoUrl(): ?string
    {
        $media = $this->relationLoaded('media') ? $this->media->firstWhere('collection_name', 'photo') : $this->getFirstMedia('photo');

        return $media?->getUrl();
    }

    /** The array the public pages read (see HomeContent::minerals()). */
    public function toAtlas(): array
    {
        $districts = $this->districts ?? [];
        $price = HomeContent::samplePrice($this->slug);

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'formula' => (string) $this->formula,
            'group' => $this->group?->slug ?? 'other',
            'groupName' => $this->group?->name ?? 'Other',
            'groupSort' => $this->group?->sort ?? 999,
            'districts' => implode(', ', $districts),
            'districtList' => $districts,
            'resource' => $this->resource ?: ($this->stage === 'exploration' ? 'Exploration required' : 'Not yet sourced'),
            'stage' => $this->stage,
            'summary' => $this->summary,
            'source' => $this->source,
            'image' => $this->specimen && isset(HomeContent::photos()[$this->specimen]) ? $this->specimen : null,
            'photo' => $this->photoUrl(),
            'price' => $price[0] ?? null,
            'unit' => $price[1] ?? null,
            'change' => $price[2] ?? null,
        ];
    }

    protected function casts(): array
    {
        return ['districts' => 'array', 'published' => 'boolean'];
    }
}
