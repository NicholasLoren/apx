<?php

namespace App\Models;

use App\Enums\ListingIntent;
use App\Enums\ListingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A marketplace listing (MOD-05). Owned by a person (D-12). Only approved
 * listings are public (FR-43). Media: `images` (public), `video` (public),
 * `documents` (private disk; served through a controller, FR-42).
 */
#[Fillable(['owner_id', 'listing_type_id', 'district_id', 'title', 'body', 'specs', 'price_minor', 'currency', 'price_unit', 'contact_preference'])]
class Listing extends Model implements HasMedia
{
    use InteractsWithMedia, SoftDeletes;

    public const MAX_IMAGES = 12;

    public const CURRENCIES = ['USD' => 2, 'UGX' => 0]; // decimals

    public const UNITS = ['t' => 'per tonne', 'kg' => 'per kg', 'mtu' => 'per mtu', 'oz' => 'per oz', 'ha' => 'per hectare', 'lot' => 'for the lot', 'month' => 'per month'];

    /** Type-specific details (FR-40), by listing type slug: key => [label, input type, hint]. */
    public const FIELDS = [
        'ore' => ['grade' => ['Grade', 'text', 'e.g. 1.8% Cu or 65% Sn'], 'tonnage' => ['Quantity (tonnes)', 'number', null]],
        'tailings' => ['grade' => ['Grade', 'text', 'e.g. 0.35% Sn'], 'tonnage' => ['Quantity (tonnes)', 'number', null]],
        'mine' => ['licence' => ['Mining licence number', 'text', 'As on the licence from the Directorate of Geological Survey and Mines'], 'area_ha' => ['Area (hectares)', 'number', null]],
        'claim-or-property' => ['licence' => ['Licence or claim reference', 'text', null], 'area_ha' => ['Area (hectares)', 'number', null]],
        'equipment' => ['make' => ['Make', 'text', null], 'model' => ['Model', 'text', null], 'year' => ['Year', 'number', null], 'hours' => ['Hours used', 'number', null]],
    ];

    protected function casts(): array
    {
        return [
            'status' => ListingStatus::class,
            'specs' => 'array',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing) {
            $listing->slug ??= static::uniqueSlug($listing->title);
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 70, '')) ?: 'listing';
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ListingType::class, 'listing_type_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function minerals(): BelongsToMany
    {
        return $this->belongsToMany(Mineral::class);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function inquiries(): MorphMany
    {
        return $this->morphMany(Inquiry::class, 'subject');
    }

    public function intentRows(): HasMany
    {
        return $this->hasMany(ListingIntentRow::class);
    }

    /** @return list<ListingIntent> */
    public function intents(): array
    {
        return $this->intentRows->map(fn ($r) => ListingIntent::from($r->intent))->all();
    }

    /** @param list<string> $intents */
    public function syncIntents(array $intents): void
    {
        DB::table('listing_intents')->where('listing_id', $this->id)->delete();
        DB::table('listing_intents')->insert(array_map(fn ($i) => ['listing_id' => $this->id, 'intent' => $i], array_values(array_unique($intents))));
        $this->unsetRelation('intentRows');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', ListingStatus::Approved->value);
    }

    public function isPublic(): bool
    {
        return $this->status === ListingStatus::Approved && ! $this->trashed();
    }

    public function priceLabel(): string
    {
        if ($this->price_minor === null || ! $this->currency) {
            return 'Offers';
        }
        $decimals = self::CURRENCIES[$this->currency] ?? 2;
        $amount = number_format($this->price_minor / (10 ** $decimals), $decimals > 0 && $this->price_minor % 100 ? $decimals : 0);
        $money = $this->currency === 'USD' ? '$'.$amount : "{$this->currency} {$amount}";

        return $money.($this->price_unit && $this->price_unit !== 'lot' ? " /{$this->price_unit}" : '');
    }

    /** Badge variant used across the site for this listing type. */
    public function variant(): string
    {
        return ['ore' => 'ore', 'tailings' => 'tail', 'mine' => 'claim', 'claim-or-property' => 'claim', 'equipment' => 'neutral'][$this->type?->slug] ?? 'neutral';
    }

    /** @return list<array{label: string, value: string}> */
    public function details(): array
    {
        $fields = self::FIELDS[$this->type?->slug] ?? [];

        return collect($fields)->filter(fn ($f, $key) => filled($this->specs[$key] ?? null))
            ->map(fn ($f, $key) => ['label' => $f[0], 'value' => (string) $this->specs[$key]])->values()->all();
    }

    /** The shape `x-apx.listing-card` takes. */
    public function card(): array
    {
        $image = $this->getFirstMedia('images');

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'kind' => $this->type?->name,
            'type' => $this->type?->slug,
            'variant' => $this->variant(),
            'district' => $this->district?->name ?? 'Uganda',
            'price' => $this->priceLabel(),
            'verified' => null, // KYC (FR-112) is not built yet
            'photo' => $image ? [
                'src' => $image->getUrl('card'),
                'width' => 640,
                'height' => 480,
                'placeholder' => null,
            ] : null,
        ];
    }

    public function registerMediaCollections(): void
    {
        // Uploads are converted to WebP first (App\Support\WebpImage).
        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/webp'])
            ->onlyKeepLatest(self::MAX_IMAGES);

        $this->addMediaCollection('video')->singleFile()->acceptsMimeTypes(['video/mp4']);

        // One 3D model, checked first by App\Support\GlbFile (file type detection
        // often reports .glb as octet-stream).
        $this->addMediaCollection('model')->singleFile()->acceptsMimeTypes(['model/gltf-binary', 'application/octet-stream']);

        $this->addMediaCollection('documents')->useDisk('local')->acceptsMimeTypes(['application/pdf']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->performOnCollections('images')
            ->fit(Fit::Crop, 640, 480)->format('webp')->quality(78)->nonQueued();
        $this->addMediaConversion('large')->performOnCollections('images')
            ->fit(Fit::Max, 1400, 1050)->format('webp')->quality(80)->nonQueued();
    }
}
