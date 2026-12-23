<?php

namespace App\Models;

use App\Support\Files\Disks;
use App\Support\HomeContent;
use App\Support\Prices\PriceFeeds;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A mineral or commodity in the atlas (FR-20, FR-21), edited in Dashboard →
 * Atlas content, and the tag listings carry (FR-40). Hidden minerals stay
 * usable as tags but leave the public atlas.
 */
#[Fillable(['slug', 'name', 'formula', 'mineral_group_id', 'resource', 'stage', 'summary', 'source', 'specimen', 'published', 'sort', 'updated_by',
    'demand_value', 'demand_unit', 'demand_year', 'demand_source'])]
class Mineral extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** Where a mineral stands, as shown on its atlas page. */
    #[Translatable]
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

    /** Districts where it occurs (FR-22), in the canonical district table. */
    public function districts(): BelongsToMany
    {
        return $this->belongsToMany(District::class, 'mineral_district')->withPivot('note')->orderBy('districts.name');
    }

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class);
    }

    /** Offerings in the services catalogue that cover this mineral (FR-11, FR-21). */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    /** News items about this mineral (FR-123). */
    public function news(): BelongsToMany
    {
        return $this->belongsToMany(NewsItem::class);
    }

    /** What buyers in Uganda paid (FR-35), newest first. Never part of the benchmark. */
    public function localPrices(): HasMany
    {
        return $this->hasMany(LocalPrice::class)->orderByDesc('recorded_on')->orderByDesc('id');
    }

    /** Prices by day (Dashboard → Prices), oldest first. */
    public function prices(): HasMany
    {
        return $this->hasMany(Price::class)->orderBy('recorded_on');
    }

    /** Manual quotes (FR-33), newest first. */
    public function quotes(): HasMany
    {
        return $this->hasMany(PriceQuote::class)->latest('id');
    }

    /** Where this mineral's price comes from automatically, if anywhere (FR-34). */
    public function priceFeed(): HasOne
    {
        return $this->hasOne(PriceFeed::class);
    }

    /** The quote in force now, if any. */
    public function activeQuote(): ?PriceQuote
    {
        $quotes = $this->relationLoaded('quotes') ? $this->quotes : $this->quotes()->get();

        return $quotes->first(fn (PriceQuote $q) => $q->isActive());
    }

    /** Reported global demand (FR-32), or null. @return array{value: float, unit: string, year: int, source: string}|null */
    public function demand(): ?array
    {
        if ($this->demand_value === null || ! $this->demand_unit || ! $this->demand_year) {
            return null;
        }

        return ['value' => (float) $this->demand_value, 'unit' => $this->demand_unit, 'year' => (int) $this->demand_year, 'source' => (string) $this->demand_source];
    }

    /**
     * The latest price and the 30 days before it, in the latest price's unit:
     * [latest Price or null, change % against the price 30 days earlier or null, list of amounts for the trend].
     *
     * @return array{0: ?Price, 1: ?float, 2: list<float>}
     */
    public function priceSummary(): array
    {
        $prices = $this->relationLoaded('prices') ? $this->prices : $this->prices()->get();
        $latest = $prices->last();
        if (! $latest) {
            return [null, null, []];
        }

        $same = $prices->where('unit', $latest->unit);
        $since = $latest->recorded_on->copy()->subDays(30);
        $reference = $same->filter(fn (Price $p) => $p->recorded_on->lte($since))->last();
        $change = $reference && $reference->amount > 0 ? round(($latest->amount - $reference->amount) / $reference->amount * 100, 2) : null;
        // The trend runs from the reference price (or the first within 30 days) to the latest.
        $trend = $same->filter(fn (Price $p) => $p->recorded_on->gt($since) || $p === $reference)->pluck('amount')->values()->all();

        return [$latest, $change, $trend];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile()->useDisk(Disks::public())->acceptsMimeTypes(['image/webp']);
        // T-21: one 3D model (.glb), checked first by App\Support\GlbFile.
        $this->addMediaCollection('model')->singleFile()->useDisk(Disks::public())->acceptsMimeTypes(['model/gltf-binary', 'application/octet-stream']);
    }

    /** The 3D model as [url, size], or null. */
    public function modelFile(): ?array
    {
        $media = $this->relationLoaded('media') ? $this->media->firstWhere('collection_name', 'model') : $this->getFirstMedia('model');

        return $media ? ['url' => $media->getUrl(), 'size' => $media->human_readable_size] : null;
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
        $districts = $this->relationLoaded('districts') ? $this->districts : $this->districts()->get(['districts.id', 'slug', 'name']);
        [$price, $change, $history] = $this->priceSummary();

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'formula' => (string) $this->formula,
            'group' => $this->group?->slug ?? 'other',
            'groupName' => $this->group?->name ?? __('Other'),
            'groupSort' => $this->group?->sort ?? 999,
            'districts' => $districts->pluck('name')->implode(', '),
            'districtList' => $districts->pluck('name')->all(),
            'districtSlugs' => $districts->pluck('slug')->all(),
            'resource' => $this->resource ?: ($this->stage === 'exploration' ? __('Exploration required') : __('Not yet sourced')),
            'stage' => $this->stage,
            'summary' => $this->summary,
            'source' => $this->source,
            'image' => $this->specimen && isset(HomeContent::photos()[$this->specimen]) ? $this->specimen : null,
            'photo' => $this->photoUrl(),
            'model' => $this->modelFile(), // T-21
            'price' => $price?->amount,
            'unit' => $price ? '/'.$price->unit : null,
            'change' => $change,
            'priceDate' => $price?->recorded_on->toDateString(),
            'priceSource' => $price?->source,
            'priceSample' => (bool) $price?->sample,
            'priceBasis' => $price?->basis,
            // A feed's own out-of-date rule (monthly World Bank prices last longer), when the price came from it.
            'staleHours' => $price ? PriceFeeds::staleHoursOf($this->relationLoaded('priceFeed') ? $this->priceFeed : $this->priceFeed()->first(), $price->source, $price->created_by) : null,
            'history' => $history,
            // Resolved when read (HomeContent::minerals), so an expiry needs no cache flush.
            'quote' => ($quote = $this->activeQuote()) ? [
                'amount' => $quote->amount, 'unit' => '/'.$quote->unit, 'basis' => $quote->basis,
                'since' => $quote->created_at->toIso8601String(), 'expires' => $quote->expires_at->toIso8601String(),
            ] : null,
            'demand' => $this->demand(),
        ];
    }

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    /** Expert and company profiles that work on this commodity (FR-50). */
    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class, 'mineral_profile');
    }

    /** FR-47 */
    public function mines(): BelongsToMany
    {
        return $this->belongsToMany(Mine::class);
    }
}
