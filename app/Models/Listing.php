<?php

namespace App\Models;

use App\Enums\ListingIntent;
use App\Enums\ListingStatus;
use App\Support\Exchange\Alerts;
use App\Support\Files\Disks;
use App\Support\Format;
use App\Support\Lists\Lists;
use App\Support\Strings\Translatable;
use Carbon\Carbon;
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
#[Fillable(['owner_id', 'listing_type_id', 'district_id', 'title', 'body', 'specs', 'price_minor', 'currency', 'price_unit', 'contact_preference',
    'quantity', 'min_order', 'max_order', 'negotiable', 'payment_methods', 'fulfilment', 'fulfilment_note'])]
class Listing extends Model implements HasMedia
{
    use InteractsWithMedia, SoftDeletes;

    public const CURRENCIES = ['USD' => 2, 'UGX' => 0, 'KES' => 2, 'TZS' => 2, 'RWF' => 0, 'EUR' => 2, 'GBP' => 2, 'CNY' => 2, 'ZAR' => 2]; // ISO 4217 decimals; Settings picks which are offered

    /**
     * Specification sheets (FR-40, FR-49), by listing type slug:
     * key => [label, input (text, number, date, select), hint, options for a select].
     * A select's options are a const array or `list:<dropdown list>`.
     */
    #[Translatable]
    public const FIELDS = [
        'ore' => [
            'grade' => ['Grade', 'text', 'e.g. 1.8% Cu or 65% Sn', null],
            'tonnage' => ['Tonnage', 'number', 'Total tonnes, if known', null],
            'analysis' => ['Chemical analysis', 'text', 'Main elements, e.g. Cu 1.8%, Fe 22%, S 9%', null],
            'moisture' => ['Moisture (%)', 'number', null, null],
            'particle_size' => ['Particle size', 'text', 'e.g. minus 10 mm', null],
            'lab' => ['Assay laboratory', 'text', 'Who did the analysis', null],
            'assay_date' => ['Assay date', 'date', null, null],
            'origin' => ['Origin', 'text', 'The mine or site it comes from', null],
        ],
        'tailings' => [
            'grade' => ['Grade', 'text', 'e.g. 0.35% Sn', null],
            'tonnage' => ['Tonnage', 'number', 'Estimated tonnes', null],
            'previous_process' => ['Previous processing', 'text', 'e.g. gravity, CIL, flotation', null],
            'particle_size' => ['Particle size distribution', 'text', 'e.g. 80% passing 75 µm', null],
            'moisture' => ['Moisture (%)', 'number', null, null],
            'test_work' => ['Test work and sampling', 'text', 'Metallurgical tests and sampling done so far', null],
            'site_access' => ['Site access and inspection', 'text', 'How buyers can visit and take samples', null],
        ],
        'mine' => ['licence' => ['Mining licence number', 'text', 'As on the licence from the Directorate of Geological Survey and Mines', null], 'area_ha' => ['Area (hectares)', 'number', null, null]],
        'claim-or-property' => ['licence' => ['Licence or claim reference', 'text', null, null], 'area_ha' => ['Area (hectares)', 'number', null, null]],
        'equipment' => [
            'category' => ['Category', 'select', null, 'list:equipment-categories'],
            'condition' => ['Condition', 'select', null, self::CONDITIONS],
            'make' => ['Manufacturer', 'text', null, null],
            'model' => ['Model', 'text', null, null],
            'capacity' => ['Capacity', 'text', 'e.g. 5 t/h or 50 kVA', null],
            'year' => ['Year of manufacture', 'number', null, null],
            'hours' => ['Hours used', 'number', null, null],
        ],
    ];

    /** Extra fields for gold (FR-49), on ore listings tagged with gold. */
    #[Translatable]
    public const GOLD_FIELDS = [
        'gold_form' => ['Gold form', 'select', null, self::GOLD_FORMS],
        'purity' => ['Declared purity (%)', 'number', 'As assayed, e.g. 92.5', null],
        'gold_content' => ['Gold content (g)', 'number', null, null],
    ];

    #[Translatable]
    public const GOLD_FORMS = ['dore' => 'Doré', 'refined' => 'Refined gold', 'concentrate' => 'Concentrate', 'bearing' => 'Gold-bearing material'];

    #[Translatable]
    public const CONDITIONS = ['new' => 'New', 'used' => 'Used', 'refurbished' => 'Refurbished', 'hire' => 'For hire'];

    /** Types that can be ordered on the exchange (FR-73). Mines and claims stay offline (FR-82). */
    public const ORDERABLE = ['ore', 'tailings', 'equipment'];

    /** How goods change hands (FR-48). */
    #[Translatable]
    public const FULFILMENT = ['collection' => 'Buyer collects', 'delivery' => 'Seller delivers', 'inspection' => 'Inspection before handover'];

    /** The specification fields for a type, with the gold fields when gold is one of the minerals. */
    public static function fieldsFor(?string $type, array $mineralSlugs = []): array
    {
        $fields = self::FIELDS[$type] ?? [];
        $fields = $type === 'ore' && in_array('gold', $mineralSlugs, true) ? self::GOLD_FIELDS + $fields : $fields;

        // Label and hint in the reader's language (NFR-09).
        return array_map(fn (array $f) => [__($f[0]), $f[1], $f[2] === null ? null : __($f[2]), $f[3]], $fields);
    }

    /** value => label for a select field. */
    public static function fieldOptions(array $field): array
    {
        $options = $field[3] ?? [];

        return is_string($options) && str_starts_with($options, 'list:') ? Lists::options(substr($options, 5)) : (array) $options;
    }

    protected function casts(): array
    {
        return [
            'status' => ListingStatus::class,
            'specs' => 'array',
            'payment_methods' => 'array',
            'fulfilment' => 'array',
            'negotiable' => 'boolean',
            'quantity' => 'float',
            'min_order' => 'float',
            'max_order' => 'float',
            'paused_at' => 'datetime',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(fn (Listing $l) => Alerts::changed($l)); // FR-77: saved offers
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

    /** FR-47: the registered mine this listing comes from. */
    public function mine(): BelongsTo
    {
        return $this->belongsTo(Mine::class);
    }

    /** FR-46: checks recorded on this listing. */
    public function checks(): HasMany
    {
        return $this->hasMany(ListingCheck::class);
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
            return __('Offers');
        }
        $money = Format::money($this->price_minor, $this->currency);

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
        $fields = self::fieldsFor($this->type?->slug, $this->relationLoaded('minerals') ? $this->minerals->pluck('slug')->all() : $this->minerals()->pluck('slug')->all());

        return collect($fields)->filter(fn ($f, $key) => filled($this->specs[$key] ?? null))
            ->map(function ($f, $key) {
                $value = $this->specs[$key];

                return ['label' => $f[0], 'value' => match ($f[1]) {
                    'select' => self::fieldOptions($f)[$value] ?? Lists::name(substr((string) ($f[3] ?? ''), 5), $value) ?? (string) $value,
                    'date' => Carbon::parse($value)->apxDate(),
                    'number' => $key === 'year' ? (string) $value : Format::quantity($value),
                    default => (string) $value,
                }];
            })->values()->all();
    }

    /** Whether the type can be ordered on the exchange (FR-73). */
    public function isOrderableType(): bool
    {
        return in_array($this->type?->slug, self::ORDERABLE, true);
    }

    /** Whether a buyer can start an order now: public, orderable, terms set, not paused, something left. */
    public function takesOrders(): bool
    {
        return $this->isPublic() && $this->isOrderableType() && $this->paused_at === null
            && $this->price_unit && $this->payment_methods && ($this->quantity === null || $this->quantity > 0);
    }

    /** The smallest and largest quantity one order may ask for, in the listing's unit. @return array{0: float, 1: ?float} */
    public function orderLimits(): array
    {
        $max = $this->max_order ?? $this->quantity;
        if ($this->quantity !== null && $max !== null) {
            $max = min($max, $this->quantity);
        }

        return [(float) ($this->min_order ?? 0), $max];
    }

    /** Payment method names, in the list's order. @return list<string> */
    public function paymentMethodNames(): array
    {
        return array_values(array_intersect_key(Lists::names('payment-methods'), array_flip($this->payment_methods ?? [])));
    }

    /** "12.5 t" in the listing's unit. */
    public function quantityLabel(?float $quantity): ?string
    {
        return $quantity === null ? null : Format::quantity($quantity).' '.$this->price_unit;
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
            'district' => $this->district?->name ?? __('Uganda'),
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
            ->onlyKeepLatest((int) setting('uploads.photos_max'));

        $this->addMediaCollection('video')->singleFile()->acceptsMimeTypes(['video/mp4']);

        // One 3D model, checked first by App\Support\GlbFile (file type detection
        // often reports .glb as octet-stream).
        $this->addMediaCollection('model')->singleFile()->acceptsMimeTypes(['model/gltf-binary', 'application/octet-stream']);

        $this->addMediaCollection('documents')->useDisk(Disks::private())->acceptsMimeTypes(['application/pdf']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->performOnCollections('images')
            ->fit(Fit::Crop, 640, 480)->format('webp')->quality(78)->nonQueued();
        $this->addMediaConversion('large')->performOnCollections('images')
            ->fit(Fit::Max, 1400, 1050)->format('webp')->quality(80)->nonQueued();
    }
}
