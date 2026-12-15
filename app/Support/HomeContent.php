<?php

namespace App\Support;

use App\Models\Mineral;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sample content for the public pages until the modules that own it exist.
 *
 * - Inventory figures (districts, stated resources) come from the planning
 *   inventory, FRD §6, and still need cited sources (FRD editorial rules).
 * - Prices, listings and experts are SAMPLES and are labelled as such on the
 *   page. They are replaced by the price feed (P2, FR-30), marketplace (P3,
 *   FR-40) and expert profiles (P4, FR-50).
 */
class HomeContent
{
    /** SAMPLE prices until the price feed (P2, FR-30): [price in USD, unit, 30-day change %]. */
    private const SAMPLE_PRICES = [
        'copper' => [9813, '/t', 0.6], 'cobalt' => [26.40, '/kg', -1.2], 'gold' => [2650, '/oz', 0.3],
        'tin' => [31200, '/t', 1.4], 'tungsten' => [345, '/mtu', -0.4], 'columbite-tantalite' => [158, '/kg', 0.9],
        'lithium' => [10850, '/t LCE', -2.1], 'beryllium' => [1193.25, '/kg', 0.0], 'iron-ore' => [104, '/t', 0.2],
        'graphite' => [620, '/t', -0.7],
    ];

    /** @return array{0: float, 1: string, 2: float}|null */
    public static function samplePrice(string $slug): ?array
    {
        return self::SAMPLE_PRICES[$slug] ?? null;
    }

    /** Group tabs for the atlas: "All", then each group that has a published mineral, in the groups' order. */
    public static function mineralGroups(): array
    {
        return ['all' => 'All'] + collect(self::minerals())->sortBy('groupSort')->pluck('groupName', 'group')->all();
    }

    /**
     * The published atlas minerals (Dashboard → Atlas content), cached until a mineral changes.
     * `price` is a sample (null = no market feed).
     *
     * @return list<array{slug: string, name: string, formula: string, group: string, groupName: string, districts: string, districtList: list<string>, resource: string, stage: string, summary: ?string, source: ?string, image: ?string, photo: ?string, price: ?float, unit: ?string, change: ?float}>
     */
    public static function minerals(): array
    {
        return Cache::rememberForever('apx.atlas', fn () => Mineral::with(['group', 'media'])->where('published', true)
            ->orderBy('sort')->orderBy('name')->get()->map->toAtlas()->all());
    }

    public static function forgetAtlas(): void
    {
        Cache::forget('apx.atlas');
    }

    public static function mineral(string $slug): ?array
    {
        return collect(self::minerals())->firstWhere('slug', $slug);
    }

    /** @return list<string> */
    public static function districtNames(array $mineral): array
    {
        return $mineral['districtList'];
    }

    /** Minerals whose district list names this district. */
    public static function mineralsIn(string $district): array
    {
        return array_values(array_filter(self::minerals(), fn ($m) => in_array($district, $m['districtList'], true)));
    }

    /** @return array{label: string, variant: string} */
    public static function stage(string $stage): array
    {
        return match ($stage) {
            'stated' => ['label' => 'Resource stated', 'variant' => 'success'],
            'grades' => ['label' => 'Grades stated', 'variant' => 'success'],
            'artisanal' => ['label' => 'Artisanal and exploration', 'variant' => 'claim'],
            default => ['label' => 'Exploration', 'variant' => 'outline'],
        };
    }

    /** Minerals that have a (sample) price, for the ticker. */
    public static function ticker(): array
    {
        return array_values(array_filter(self::minerals(), fn ($m) => $m['price'] !== null));
    }

    /** Marketplace filter tabs (FR-40 types; industrial minerals shown on their own). */
    public static function listingTypes(): array
    {
        return ['all' => 'All', 'ore' => 'Ore and concentrate', 'tailings' => 'Tailings', 'claim' => 'Mines and claims', 'equipment' => 'Equipment', 'industrial' => 'Industrial minerals'];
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

    /** @return list<array{name: string, role: string, place: string, skills: list<string>, minerals: list<string>}> */
    public static function experts(): array
    {
        return [
            ['name' => 'Grace Atim', 'role' => 'Exploration geologist', 'place' => 'Kasese', 'skills' => ['Mapping', 'Sampling plans', 'Resource reviews'], 'minerals' => ['copper', 'cobalt']],
            ['name' => 'Daniel Ssempijja', 'role' => 'Mining lawyer', 'place' => 'Kampala', 'skills' => ['Licences', 'Joint ventures', 'Due diligence'], 'minerals' => []],
            ['name' => 'Esther Namubiru', 'role' => 'ESG and resettlement specialist', 'place' => 'Tororo', 'skills' => ['ESIA', 'Community agreements', 'Resettlement'], 'minerals' => ['phosphates', 'rare-earths']],
            ['name' => 'Moses Okello', 'role' => 'Metallurgist', 'place' => 'Kabale', 'skills' => ['Test work', 'Process design', 'Concentrate quality'], 'minerals' => ['tungsten', 'tin', 'iron-ore']],
        ];
    }

    /** @return list<array{title: string, text: string, icon: string, service: string, slug: string, includes: list<string>}> */
    public static function services(): array
    {
        return [
            ['title' => 'Exploration and geology', 'text' => 'Desktop studies, mapping, sampling plans and resource reviews by registered geologists.', 'icon' => 'mountain', 'service' => 'geology', 'slug' => 'exploration-and-geology',
                'includes' => ['Desktop study of existing reports and maps', 'Field mapping and sampling plans', 'Laboratory selection and chain of custody', 'Resource reviews against reporting codes', 'Site visits anywhere in Uganda']],
            ['title' => 'Licensing and compliance', 'text' => 'Mining licences, environmental approvals and community agreements, handled with local counsel.', 'icon' => 'file-check', 'service' => 'compliance', 'slug' => 'licensing-and-compliance',
                'includes' => ['Licence applications and renewals with the mining cadastre', 'Environmental and social impact assessments', 'Community and landowner agreements', 'Reporting and royalty obligations', 'Due diligence on claims before you buy']],
            ['title' => 'Project management', 'text' => 'One accountable manager for your programme: budget, contractors, reporting and site visits.', 'icon' => 'calendar-check', 'service' => 'project-management', 'slug' => 'project-management',
                'includes' => ['A single accountable project manager', 'Budget and schedule tracking', 'Contractor selection and supervision', 'Monthly reports with photos from site', 'Health, safety and environment oversight']],
            ['title' => 'Expert sourcing', 'text' => 'Tell us the brief; we shortlist checked geologists, surveyors, metallurgists and lawyers.', 'icon' => 'users', 'service' => 'expert-sourcing', 'slug' => 'expert-sourcing',
                'includes' => ['A written brief agreed with you', 'A shortlist of checked professionals', 'Credentials and references verified', 'Interviews arranged on your schedule', 'Contract and payment through APXTRACT']],
        ];
    }

    public static function service(string $slug): ?array
    {
        return collect(self::services())->firstWhere('slug', $slug);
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

    /** Deterministic 30-point sample trend for a sparkline (0–30 scale). */
    public static function trend(string $seed, bool $up): string
    {
        $s = crc32($seed) % 2147483647 ?: 7;
        $rnd = function () use (&$s) {
            $s = ($s * 16807) % 2147483647;

            return $s / 2147483647;
        };

        $v = 15.0;
        $points = [];
        for ($i = 0; $i < 30; $i++) {
            $v += ($rnd() - 0.5) * 4 + ($up ? 0.18 : -0.18);
            $v = max(3, min(27, $v));
            $points[] = number_format($i * 110 / 29, 1, '.', '').' '.number_format(30 - $v, 1, '.', '');
        }

        return 'M'.implode(' L', $points);
    }
}
