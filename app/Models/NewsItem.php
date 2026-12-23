<?php

namespace App\Models;

use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A mineral news item (FR-123): our own short summary of a report elsewhere,
 * with the source, its date and a link. A draft waits for review; it shows
 * on /news only once someone with `news.publish` publishes it. A discovery
 * claim names who made it (`claimed_by`).
 */
#[Fillable(['title', 'summary', 'country', 'source_name', 'source_url', 'source_date', 'claimed_by', 'news_source_id', 'import_excerpt', 'published_at', 'published_by', 'created_by', 'updated_by'])]
class NewsItem extends Model
{
    /** Uganda and its region: ISO 3166 code => name. */
    #[Translatable]
    public const COUNTRIES = [
        'UG' => 'Uganda', 'KE' => 'Kenya', 'TZ' => 'Tanzania', 'RW' => 'Rwanda', 'BI' => 'Burundi',
        'SS' => 'South Sudan', 'CD' => 'DR Congo', 'ET' => 'Ethiopia', 'SO' => 'Somalia',
    ];

    public const PER_PAGE = 20;

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** Stored as a plain date (Y-m-d) on every database, read as a Carbon date. */
    protected function sourceDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Carbon::parse($value)->startOfDay(),
            set: fn ($value) => $value === null ? null : Carbon::parse($value)->toDateString(),
        );
    }

    /** The feed it was imported from, if any (FR-123). */
    public function source(): BelongsTo
    {
        return $this->belongsTo(NewsSource::class, 'news_source_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function countryName(): string
    {
        return __(self::COUNTRIES[$this->country] ?? $this->country);
    }

    /** The source's site, for the link text: "newvision.co.ug". */
    public function sourceHost(): string
    {
        return preg_replace('/^www\./', '', (string) parse_url($this->source_url, PHP_URL_HOST));
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class)->orderBy('sort')->orderBy('name');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
