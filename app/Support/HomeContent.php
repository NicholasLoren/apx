<?php

namespace App\Support;

/**
 * Content for the home page until the modules that own it exist.
 *
 * - Inventory figures (districts, stated resources) come from the planning
 *   inventory, FRD §6, and still need cited sources (FRD editorial rules).
 * - Prices, listings and experts are SAMPLES and are labelled as such on the
 *   page. They are replaced by the price feed (P2, FR-30), marketplace (P3,
 *   FR-40) and expert profiles (P4, FR-50).
 */
class HomeContent
{
    /** @return array<string, string> */
    public static function mineralGroups(): array
    {
        return [
            'all' => 'All',
            'metals' => 'Base and precious metals',
            'battery' => 'Battery and technology',
            'industrial' => 'Industrial',
        ];
    }

    /**
     * Inventory rows. `price` is a sample (null = no market feed).
     *
     * @return list<array{name: string, formula: string, group: string, districts: string, resource: string, stage: string, price: ?float, unit: ?string, change: ?float}>
     */
    public static function minerals(): array
    {
        $rows = [
            ['Copper', 'Cu', 'metals', 'Kasese, Kotido, Bushenyi, Mbarara', '6.5 Mt @ 1.77% Cu', 'stated', 9813, '/t', 0.6],
            ['Cobalt', 'Co', 'battery', 'Kasese', '5.5 Mt @ 0.17% Co', 'stated', 26.40, '/kg', -1.2],
            ['Gold', 'Au', 'metals', 'Buhweju, Busia, Mubende, Kassanda, Moroto and 7 more', 'Not yet sourced', 'artisanal', 2650, '/oz', 0.3],
            ['Tin (cassiterite)', 'SnO₂', 'metals', 'Ntungamo, Isingiro, Kabale, Kisoro', 'Kikagati 0.38% Sn; Mwerasandu 0.35%', 'grades', 31200, '/t', 1.4],
            ['Tungsten (wolframite)', '(Fe,Mn)WO₄', 'metals', 'Kabale, Kisoro, Mubende, Rakai', '28.4 Mt+ @ 0.15–4%', 'stated', 345, '/mtu', -0.4],
            ['Columbite-tantalite', '(Fe,Mn)(Nb,Ta)₂O₆', 'battery', 'Ntungamo, Bushenyi, Kanungu, Tororo and 5 more', 'Nb 130 Mt @ 0.20% (Tororo)', 'stated', 158, '/kg', 0.9],
            ['Lithium', 'Li', 'battery', 'Kabale, Ntungamo, Mukono, Mubende', 'Exploration required', 'exploration', 10850, '/t LCE', -2.1],
            ['Beryllium', 'Be', 'battery', 'Ntungamo, Bushenyi, Kanungu and 3 more', 'Exploration required', 'exploration', 1193.25, '/kg', 0.0],
            ['Iron ore', 'Fe', 'metals', 'Kabale, Kisoro, Kanungu, Hoima, Moroto, Kotido', '326.77 Mt @ 40–65% Fe (south-west)', 'stated', 104, '/t', 0.2],
            ['Rare earths', 'REE', 'battery', 'Manafwa, Tororo, Bugiri, Bugweri, Iganga', '73.6 Mt @ 0.32% (Tororo)', 'stated', null, null, null],
            ['Graphite', 'C', 'battery', 'Kitgum', '24.5 Mt measured @ 6–8% C', 'stated', 620, '/t', -0.7],
            ['Phosphates', 'Ca₅(PO₄)₃F', 'industrial', 'Tororo, Manafwa, Napak', '230 Mt @ 13.1% (Sukulu)', 'stated', null, null, null],
            ['Vermiculite', '(Mg,Fe)₃(Si,Al)₄O₁₀(OH)₂', 'industrial', 'Tororo, Manafwa', '54.9 Mt (Manafwa)', 'stated', null, null, null],
            ['Marble', 'CaCO₃', 'industrial', 'Moroto, Kaabong, Moyo', 'Over 1 Bt (Karamoja)', 'stated', null, null, null],
        ];

        return array_map(fn (array $r) => array_combine(
            ['name', 'formula', 'group', 'districts', 'resource', 'stage', 'price', 'unit', 'change'],
            $r,
        ), $rows);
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

    /** @return list<array{title: string, image: string, kind: string, variant: string, district: string, price: string, verified: bool}> */
    public static function listings(): array
    {
        return [
            ['title' => 'Copper sulphide ore, 40 t lot', 'image' => 'chalcopyrite', 'kind' => 'Ore', 'variant' => 'ore', 'district' => 'Kasese', 'price' => '$2,900 /t', 'verified' => true],
            ['title' => 'Cassiterite tailings, 120 t', 'image' => 'cassiterite', 'kind' => 'Tailings', 'variant' => 'tail', 'district' => 'Ntungamo', 'price' => 'Price on request', 'verified' => true],
            ['title' => 'Wolframite concentrate, 8 t', 'image' => 'wolframite', 'kind' => 'Ore', 'variant' => 'ore', 'district' => 'Kabale', 'price' => '$270 /mtu', 'verified' => true],
            ['title' => 'Alluvial gold claim, 4.2 ha', 'image' => 'gold', 'kind' => 'Claim', 'variant' => 'claim', 'district' => 'Mubende', 'price' => 'Offers', 'verified' => false],
            ['title' => 'Columbite-tantalite, 2 t', 'image' => 'coltan', 'kind' => 'Ore', 'variant' => 'ore', 'district' => 'Kanungu', 'price' => '$142 /kg', 'verified' => true],
            ['title' => 'Exfoliated vermiculite, bagged', 'image' => 'vermiculite', 'kind' => 'Industrial', 'variant' => 'ind', 'district' => 'Manafwa', 'price' => '$380 /t', 'verified' => true],
        ];
    }

    /** @return list<array{name: string, role: string, place: string}> */
    public static function experts(): array
    {
        return [
            ['name' => 'Grace Atim', 'role' => 'Exploration geologist', 'place' => 'Kasese'],
            ['name' => 'Daniel Ssempijja', 'role' => 'Mining lawyer', 'place' => 'Kampala'],
            ['name' => 'Esther Namubiru', 'role' => 'ESG and resettlement specialist', 'place' => 'Tororo'],
            ['name' => 'Moses Okello', 'role' => 'Metallurgist', 'place' => 'Kabale'],
        ];
    }

    /** @return list<array{title: string, text: string, icon: string, service: string}> */
    public static function services(): array
    {
        return [
            ['title' => 'Exploration and geology', 'text' => 'Desktop studies, mapping, sampling plans and resource reviews by registered geologists.', 'icon' => 'mountain', 'service' => 'geology'],
            ['title' => 'Licensing and compliance', 'text' => 'Mining licences, environmental approvals and community agreements, handled with local counsel.', 'icon' => 'file-check', 'service' => 'compliance'],
            ['title' => 'Project management', 'text' => 'One accountable manager for your programme: budget, contractors, reporting and site visits.', 'icon' => 'calendar-check', 'service' => 'project-management'],
            ['title' => 'Expert sourcing', 'text' => 'Tell us the brief; we shortlist checked geologists, surveyors, metallurgists and lawyers.', 'icon' => 'users', 'service' => 'expert-sourcing'],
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

        return '$'.number_format($price, $decimals).' '.$unit;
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
