<?php

namespace App\Support;

use App\Models\Mineral;
use App\Models\Profile;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sample content for the public pages until the modules that own it exist.
 *
 * - Inventory figures (districts, stated resources) come from the planning
 *   inventory, FRD §6, and still need cited sources (FRD editorial rules).
 * - Atlas minerals and prices come from the database (Dashboard → Atlas
 *   content, Dashboard → Prices); install-time sample prices say so.
 * - Services come from the database (Dashboard → Services). The project
 *   management and expert sourcing pages (FR-90, FR-100) are written copy.
 * - Listings and experts are SAMPLES and are labelled as such on the page.
 *   They are replaced by the marketplace (P3, FR-40) and expert profiles (P4, FR-50).
 */
class HomeContent
{
    /** Cache key for the atlas; bump the version when toAtlas() changes shape, so old entries are never read. */
    private const ATLAS_CACHE = 'apx.atlas.v3';

    /** Group tabs for the atlas: "All", then each group that has a published mineral, in the groups' order. */
    public static function mineralGroups(): array
    {
        return ['all' => __('All')] + collect(self::minerals())->sortBy('groupSort')->pluck('groupName', 'group')->all();
    }

    /**
     * The published atlas minerals (Dashboard → Atlas content), cached until a mineral changes.
     * `price` is the latest recorded price (null = no market price); `history` feeds the trend line.
     *
     * @return list<array{slug: string, name: string, formula: string, group: string, groupName: string, districts: string, districtList: list<string>, districtSlugs: list<string>, resource: string, stage: string, summary: ?string, source: ?string, image: ?string, photo: ?string, price: ?float, unit: ?string, change: ?float, priceDate: ?string, priceSource: ?string, priceSample: bool, priceBasis: ?string, priceQuote: bool, quoteUntil: ?string, priceStale: bool, history: list<float>, demand: ?array}>
     */
    public static function minerals(): array
    {
        $cached = Cache::rememberForever(self::ATLAS_CACHE, fn () => Mineral::with(['group', 'media', 'prices', 'quotes', 'priceFeed', 'districts:id,slug,name'])->where('published', true)
            ->orderBy('sort')->orderBy('name')->get()->map->toAtlas()->all());

        return array_map(self::resolvePrice(...), $cached);
    }

    /**
     * The price to show now (FR-31, FR-33): a manual quote in force replaces the
     * latest entry and has no 30-day change; otherwise the entry is flagged
     * stale once it is older than Settings → Prices allows. Done on every read,
     * so quotes expire and prices go stale without clearing the cache.
     */
    private static function resolvePrice(array $m): array
    {
        $quote = $m['quote'] ?? null;
        $m['priceQuote'] = false;
        $m['quoteUntil'] = null;
        $m['priceStale'] = false;

        if ($quote && Carbon::parse($quote['expires'])->isFuture()) {
            return ['price' => $quote['amount'], 'unit' => $quote['unit'], 'priceBasis' => $quote['basis'], 'change' => null,
                'priceDate' => Carbon::parse($quote['since'])->toDateString(), 'priceSource' => null, 'priceSample' => false,
                'priceQuote' => true, 'quoteUntil' => $quote['expires']] + $m;
        }

        $m['priceStale'] = $m['price'] !== null && $m['priceDate'] !== null && self::isStale($m['priceDate'], $m['staleHours'] ?? null);

        return $m;
    }

    /** Whether a price for this day is older than Settings → Prices allows (default 24 hours after the day ends). */
    public static function isStale(string $date, ?int $hours = null): bool
    {
        return Carbon::parse($date)->endOfDay()->addHours($hours ?? (int) setting('prices.stale_hours'))->isPast();
    }

    /** Where a shown price comes from and when, for the line beside it: "LME, 15 Dec 2026", "Manual quote until 20 Dec 2026". */
    public static function priceNote(array $m): string
    {
        if ($m['priceQuote'] ?? false) {
            return __('Manual quote by the :app team, until :date', ['app' => config('app.name'), 'date' => Format::date(Carbon::parse($m['quoteUntil']))]);
        }

        $basis = $m['priceBasis'] ?? null;

        return ($m['priceSample'] ? __('Sample, not market data') : ($m['priceSource'] ?: config('app.name')))
            .($basis ? ' ('.$basis.')' : '').', '.Format::date(Carbon::parse($m['priceDate']));
    }

    public static function forgetAtlas(): void
    {
        Cache::forget(self::ATLAS_CACHE);
    }

    public static function mineral(string $slug): ?array
    {
        return collect(self::minerals())->firstWhere('slug', $slug);
    }

    /** Published minerals linked to this district, by its slug. */
    public static function mineralsIn(string $districtSlug): array
    {
        return array_values(array_filter(self::minerals(), fn ($m) => in_array($districtSlug, $m['districtSlugs'], true)));
    }

    /** @return array{label: string, variant: string} */
    public static function stage(string $stage): array
    {
        return match ($stage) {
            'stated' => ['label' => __('Resource stated'), 'variant' => 'success'],
            'grades' => ['label' => __('Grades stated'), 'variant' => 'success'],
            'artisanal' => ['label' => __('Artisanal and exploration'), 'variant' => 'claim'],
            default => ['label' => __('Exploration'), 'variant' => 'outline'],
        };
    }

    /** Whether any price shown is a sample or stale, and the newest price date. @return array{sample: bool, stale: bool, date: ?string} */
    public static function priceStatus(): array
    {
        $priced = collect(self::ticker());

        return ['sample' => $priced->contains('priceSample', true), 'stale' => $priced->contains('priceStale', true), 'date' => $priced->max('priceDate')];
    }

    /** Minerals that have a price, for the ticker. */
    public static function ticker(): array
    {
        return array_values(array_filter(self::minerals(), fn ($m) => $m['price'] !== null));
    }

    /** Marketplace filter tabs (FR-40 types; industrial minerals shown on their own). */
    public static function listingTypes(): array
    {
        return ['all' => __('All'), 'ore' => __('Ore and concentrate'), 'tailings' => __('Tailings'), 'claim' => __('Mines and claims'), 'equipment' => __('Equipment'), 'industrial' => __('Industrial minerals')];
    }

    /** @return list<array{slug: string, title: string, image: string, kind: string, type: string, variant: string, mineral: string, district: string, price: string, verified: bool}> */
    public static function listings(): array
    {
        $types = ['Ore' => 'ore', 'Tailings' => 'tailings', 'Claim' => 'claim', 'Industrial' => 'industrial'];
        $minerals = ['chalcopyrite' => 'copper', 'cassiterite' => 'tin', 'wolframite' => 'tungsten', 'gold' => 'gold', 'coltan' => 'columbite-tantalite', 'vermiculite' => 'vermiculite'];

        return array_map(fn (array $l) => $l + [
            'slug' => Str::slug($l['title']),
            'type' => $types[$l['kind']],
            'mineral' => $minerals[$l['image']],
        ], [
            ['title' => 'Copper sulphide ore, 40 t lot', 'image' => 'chalcopyrite', 'kind' => 'Ore', 'variant' => 'ore', 'district' => 'Kasese', 'price' => '$2,900 /t', 'verified' => true],
            ['title' => 'Cassiterite tailings, 120 t', 'image' => 'cassiterite', 'kind' => 'Tailings', 'variant' => 'tail', 'district' => 'Ntungamo', 'price' => 'Price on request', 'verified' => true],
            ['title' => 'Wolframite concentrate, 8 t', 'image' => 'wolframite', 'kind' => 'Ore', 'variant' => 'ore', 'district' => 'Kabale', 'price' => '$270 /mtu', 'verified' => true],
            ['title' => 'Alluvial gold claim, 4.2 ha', 'image' => 'gold', 'kind' => 'Claim', 'variant' => 'claim', 'district' => 'Mubende', 'price' => 'Offers', 'verified' => false],
            ['title' => 'Columbite-tantalite, 2 t', 'image' => 'coltan', 'kind' => 'Ore', 'variant' => 'ore', 'district' => 'Kanungu', 'price' => '$142 /kg', 'verified' => true],
            ['title' => 'Exfoliated vermiculite, bagged', 'image' => 'vermiculite', 'kind' => 'Industrial', 'variant' => 'ind', 'district' => 'Manafwa', 'price' => '$380 /t', 'verified' => true],
        ]);
    }

    public static function listing(string $slug): ?array
    {
        return collect(self::listings())->firstWhere('slug', $slug);
    }

    /**
     * Experts for the home, district and mineral pages (FR-52): live profiles,
     * newest first, or the four samples until the first profile is approved.
     * $narrow limits the live query; $sample filters the samples the same way.
     *
     * @return list<array{name: string, role: string, place: string, districts: list<string>, skills: list<string>, minerals: list<string>, url: ?string, photo: ?string, availability: ?string, sample: bool}>
     */
    public static function experts(int $limit = 12, ?\Closure $narrow = null, ?\Closure $sample = null): array
    {
        if (self::expertsAreSamples()) {
            return array_values(array_filter(self::sampleExperts(), $sample ?? fn () => true));
        }

        $live = Profile::published()->experts()->when($narrow, $narrow)->with('districts', 'minerals:id,slug', 'owner.media', 'media')
            ->orderByRaw("availability = 'unavailable'")->latest('published_at')->limit($limit)->get();

        return $live->map(fn (Profile $p) => [
            'name' => $p->name,
            'role' => $p->title ?: $p->headline,
            'place' => $p->placeLabel() ?? 'Uganda',
            'districts' => $p->districts->pluck('name')->all(),
            'skills' => array_slice($p->disciplineNames(), 0, 3),
            'minerals' => $p->minerals->pluck('slug')->all(),
            'url' => route('experts.show', $p),
            'photo' => $p->photoUrl(),
            'availability' => $p->availabilityLabel(),
            'sample' => false,
        ])->all();
    }

    /** @return list<array<string, mixed>> */
    private static function sampleExperts(): array
    {
        return array_map(fn ($x) => $x + ['districts' => [$x['place']], 'url' => null, 'photo' => null, 'availability' => null, 'sample' => true], [
            ['name' => 'Grace Atim', 'role' => 'Exploration geologist', 'place' => 'Kasese', 'skills' => ['Mapping', 'Sampling plans', 'Resource reviews'], 'minerals' => ['copper', 'cobalt']],
            ['name' => 'Daniel Ssempijja', 'role' => 'Mining lawyer', 'place' => 'Kampala', 'skills' => ['Licences', 'Joint ventures', 'Due diligence'], 'minerals' => []],
            ['name' => 'Esther Namubiru', 'role' => 'ESG and resettlement specialist', 'place' => 'Tororo', 'skills' => ['ESIA', 'Community agreements', 'Resettlement'], 'minerals' => ['phosphates', 'rare-earths']],
            ['name' => 'Moses Okello', 'role' => 'Metallurgist', 'place' => 'Kabale', 'skills' => ['Test work', 'Process design', 'Concentrate quality'], 'minerals' => ['tungsten', 'tin', 'iron-ore']],
        ]);
    }

    public static function expertsAreSamples(): bool
    {
        return ! Profile::published()->experts()->exists();
    }

    /**
     * The service areas for the home page and the booking page: the two catalogue
     * families (Dashboard → Services, FR-10), then project management and expert
     * sourcing, which have their own landing pages (FR-90, FR-100).
     *
     * @return list<array{title: string, text: string, icon: string, url: string}>
     */
    public static function services(): array
    {
        return [
            ['title' => __(Service::FAMILIES['core'][0]), 'text' => __(Service::FAMILIES['core'][1]), 'icon' => 'mountain', 'url' => route('services.family', 'core')],
            ['title' => __(Service::FAMILIES['governance'][0]), 'text' => __(Service::FAMILIES['governance'][1]), 'icon' => 'landmark', 'url' => route('services.family', 'governance')],
            ...array_map(fn ($s) => $s + ['url' => route('services.show', $s['slug'])], self::deliveryServices()),
        ];
    }

    /**
     * Project management (FR-90) and expert sourcing (FR-100) as cards for the
     * home and booking pages. Their own pages are CMS pages (FR-122).
     *
     * @return list<array{title: string, text: string, icon: string, service: string, slug: string}>
     */
    public static function deliveryServices(): array
    {
        return [
            ['title' => __('Project management'), 'text' => __('One accountable manager for your programme: budget, contractors, reporting and site visits.'), 'icon' => 'calendar-check', 'service' => 'project-management', 'slug' => 'project-management'],
            ['title' => __('Expert sourcing'), 'text' => __('Tell us the brief; we shortlist checked geologists, surveyors, metallurgists and lawyers.'), 'icon' => 'users', 'service' => 'expert-sourcing', 'slug' => 'expert-sourcing'],
        ];
    }

    /** @return list<array{image: string, name: string, where: string}> */
    public static function specimens(): array
    {
        return [
            ['image' => 'copper', 'name' => 'Native copper', 'where' => 'Kasese'],
            ['image' => 'chalcopyrite', 'name' => 'Chalcopyrite (copper ore)', 'where' => 'Kasese, Bushenyi'],
            ['image' => 'malachite', 'name' => 'Malachite (copper carbonate)', 'where' => 'Copper districts'],
            ['image' => 'gold', 'name' => 'Gold', 'where' => 'Busia, Mubende, Buhweju'],
            ['image' => 'cassiterite', 'name' => 'Cassiterite (tin)', 'where' => 'Ntungamo, Isingiro'],
            ['image' => 'wolframite', 'name' => 'Wolframite (tungsten)', 'where' => 'Kabale, Kisoro'],
            ['image' => 'coltan', 'name' => 'Columbite-tantalite', 'where' => 'Ntungamo, Kanungu'],
            ['image' => 'cobaltite', 'name' => 'Cobaltite (cobalt)', 'where' => 'Kasese'],
            ['image' => 'spodumene', 'name' => 'Spodumene (lithium)', 'where' => 'Exploration targets'],
            ['image' => 'beryl', 'name' => 'Beryl (beryllium)', 'where' => 'Ntungamo, Mubende'],
            ['image' => 'hematite', 'name' => 'Hematite (iron)', 'where' => 'Kabale, Kisoro'],
            ['image' => 'monazite', 'name' => 'Monazite (rare earths)', 'where' => 'Tororo, Manafwa'],
            ['image' => 'apatite', 'name' => 'Apatite (phosphate)', 'where' => 'Tororo (Sukulu)'],
            ['image' => 'vermiculite', 'name' => 'Vermiculite', 'where' => 'Manafwa, Tororo'],
        ];
    }

    /** Photo metadata keyed by image name (resources/data/specimens.php). */
    public static function photos(): array
    {
        static $photos;

        return $photos ??= require resource_path('data/specimens.php');
    }

    public static function price(?float $price, ?string $unit): string
    {
        if ($price === null) {
            return '';
        }

        $decimals = $price < 100 ? 2 : 0;
        if ($price >= 100 && fmod($price, 1.0) !== 0.0) {
            $decimals = 2;
        }

        return '$'.Format::number($price, $decimals).' '.$unit;
    }

    /** An SVG path (110 × 30 box) through the prices, or '' with fewer than two. @param list<float> $values */
    public static function trend(array $values): string
    {
        if (count($values) < 2) {
            return '';
        }
        [$min, $max] = [min($values), max($values)];
        $span = $max - $min ?: 1;
        $last = count($values) - 1;
        $points = [];
        foreach (array_values($values) as $i => $v) {
            $y = $max === $min ? 15 : 27 - ($v - $min) / $span * 24;
            $points[] = number_format($i * 110 / $last, 1, '.', '').' '.number_format($y, 1, '.', '');
        }

        return 'M'.implode(' L', $points);
    }
}
