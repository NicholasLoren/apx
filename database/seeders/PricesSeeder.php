<?php

namespace Database\Seeders;

use App\Models\Mineral;
use App\Models\Price;
use App\Support\HomeContent;
use Illuminate\Database\Seeder;

/**
 * SAMPLE prices for a new install: 31 days per mineral, ending today, marked
 * `sample` so the public pages say so. Runs only while there are no prices;
 * once the team records real prices (Dashboard → Prices) it never runs again.
 */
class PricesSeeder extends Seeder
{
    /** [price today in USD, unit short form, 30-day change %]. */
    public const SAMPLES = [
        'copper' => [9813, 't', 0.6], 'cobalt' => [26.40, 'kg', -1.2], 'gold' => [2650, 'oz', 0.3],
        'tin' => [31200, 't', 1.4], 'tungsten' => [345, 'mtu', -0.4], 'columbite-tantalite' => [158, 'kg', 0.9],
        'lithium' => [10850, 't LCE', -2.1], 'beryllium' => [1193.25, 'kg', 0.0], 'iron-ore' => [104, 't', 0.2],
        'graphite' => [620, 't', -0.7],
    ];

    public function run(): void
    {
        if (Price::exists()) {
            return;
        }

        $minerals = Mineral::whereIn('slug', array_keys(self::SAMPLES))->pluck('id', 'slug');
        $today = today();
        $rows = [];
        foreach (self::SAMPLES as $slug => [$end, $unit, $change]) {
            if (! isset($minerals[$slug])) {
                continue;
            }
            $start = $end / (1 + $change / 100);
            // A random walk pinned to the start and end prices (a Brownian bridge), so the line looks like a market.
            $seed = crc32($slug) ?: 7;
            $walk = [0.0];
            for ($i = 1; $i <= 30; $i++) {
                $seed = ($seed * 16807) % 2147483647;
                $walk[] = $walk[$i - 1] + (($seed / 2147483647) - 0.5) * 0.004 * $end;
            }
            for ($day = 30; $day >= 0; $day--) {
                $i = 30 - $day;
                $bridge = $walk[$i] - $walk[30] * $i / 30;
                $rows[] = [
                    'mineral_id' => $minerals[$slug],
                    'amount' => round($start + ($end - $start) * $i / 30 + $bridge, 2),
                    'unit' => $unit,
                    'recorded_on' => $today->copy()->subDays($day)->toDateString(),
                    'source' => 'Sample price',
                    'sample' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            Price::insert($chunk);
        }
        HomeContent::forgetAtlas();
    }
}
