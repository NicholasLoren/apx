<?php

namespace App\Support\Prices;

use App\Models\Price;
use App\Models\PriceFeed;
use App\Support\Prices\Sources\MetalpriceApi;
use App\Support\Prices\Sources\MetalsApi;
use App\Support\Prices\Sources\MetalsDev;
use App\Support\Prices\Sources\PriceSource;
use App\Support\Prices\Sources\PriceSourceException;
use App\Support\Prices\Sources\WorldBank;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Automatic prices (FR-34, FR-30). Each mineral may have a feed (Dashboard → Prices): a
 * source, the provider's code, a factor to our unit and a basis. `apx:prices:fetch` runs
 * every five minutes and asks each source no more often than Settings → Prices allows.
 * A price typed in by staff for the same day is kept unless Settings says feeds replace it.
 */
class PriceFeeds
{
    /** Free World Bank feeds installed by default, by mineral slug. */
    public const DEFAULTS = [
        'copper' => ['Copper', 't', 'LME grade A, monthly average'],
        'tin' => ['Tin', 't', 'LME refined, 99.85%, monthly average'],
        'gold' => ['Gold', 'oz', 'London, 99.5%, monthly average'],
        'iron-ore' => ['Iron ore, cfr spot', 't', '62% Fe fines, CFR China, monthly average'],
        'phosphates' => ['Phosphate rock', 't', 'Morocco, monthly average'],
    ];

    /** Units on each source's page, and factors that turn them into ours, shown as hints in the feed form. */
    public const FACTORS = [
        'Troy ounce → tonne' => 32150.7466,
        'Ounce → tonne' => 35273.9619,
        'Pound → tonne' => 2204.62262,
        'Troy ounce → kilogram' => 32.1507466,
        'Ounce → kilogram' => 35.2739619,
        'Tonne → kilogram' => 0.001,
        'Same unit' => 1,
    ];

    /** Where each source's price is credited on the site. */
    public const CREDIT = ['worldbank' => 'World Bank Pink Sheet', 'metals_api' => 'Metals-API', 'metalpriceapi' => 'MetalpriceAPI', 'metals_dev' => 'Metals.dev'];

    /** @param array<string, int> $minerals slug => id */
    public static function installDefaults(array $minerals): int
    {
        $added = 0;
        foreach (self::DEFAULTS as $slug => [$symbol, $unit, $basis]) {
            if (isset($minerals[$slug]) && ! DB::table('price_feeds')->where('mineral_id', $minerals[$slug])->exists()) {
                DB::table('price_feeds')->insert(['mineral_id' => $minerals[$slug], 'source' => 'worldbank', 'symbol' => $symbol, 'factor' => 1, 'unit' => $unit,
                    'basis' => $basis, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
                $added++;
            }
        }

        return $added;
    }

    /** The feed's out-of-date hours when a price came from it (no author, the feed's credit), else null for the general rule. */
    public static function staleHoursOf(?PriceFeed $feed, ?string $source, ?int $createdBy): ?int
    {
        return $feed && $createdBy === null && $source === (self::CREDIT[$feed->source] ?? null) ? $feed->staleHours() : null;
    }

    /** A monthly source is only out of date after its next month should have come. */
    public static function staleHoursFor(string $source): int
    {
        return $source === 'worldbank' ? 24 * 50 : (int) setting('prices.stale_hours');
    }

    public function source(string $name): PriceSource
    {
        return match ($name) {
            'worldbank' => app(WorldBank::class),
            'metals_api' => app(MetalsApi::class),
            'metalpriceapi' => app(MetalpriceApi::class),
            'metals_dev' => app(MetalsDev::class),
        };
    }

    /**
     * Ask each source that is due, or every source with $force. Returns
     * ['prices' => prices written, 'errors' => [source => message]].
     *
     * @param  Collection<int, PriceFeed>|null  $only  just these feeds (the "Fetch now" button)
     */
    public function run(bool $force = false, ?Collection $only = null): array
    {
        $written = 0;
        $errors = [];
        $feeds = $only ?? PriceFeed::where('active', true)->with('mineral')->get();
        foreach ($feeds->groupBy('source') as $source => $group) {
            if (! $force && ! $this->due($source)) {
                continue;
            }
            Cache::put("prices:ran:$source", now()->getTimestamp(), now()->addDays(2));
            try {
                $prices = $this->source($source)->fetch($group->pluck('symbol')->unique()->values()->all());
            } catch (PriceSourceException $e) {
                $errors[$source] = $e->getMessage();
                PriceFeed::whereKey($group->pluck('id')->all())->update(['last_error' => Str::limit($e->getMessage(), 250), 'last_error_at' => now()]);

                continue;
            }
            foreach ($group as $feed) {
                $series = $prices[$feed->symbol] ?? null;
                if (! $series) {
                    $feed->update(['last_error' => __(':source did not return “:symbol”. Check the code in the feed.', ['source' => self::CREDIT[$source], 'symbol' => $feed->symbol]), 'last_error_at' => now()]);

                    continue;
                }
                $written += $this->store($feed, $series);
            }
        }

        return ['prices' => $written, 'errors' => $errors];
    }

    private function due(string $source): bool
    {
        $minutes = $source === 'worldbank' ? (int) setting('prices.worldbank_hours') * 60 : (int) setting('prices.api_minutes');
        $last = Cache::get("prices:ran:$source");

        return ! $last || $last <= now()->subMinutes(max(1, $minutes))->getTimestamp();
    }

    /** @param array<string, float> $series date => value in the provider's unit */
    private function store(PriceFeed $feed, array $series): int
    {
        $written = 0;
        $replace = (bool) setting('prices.feed_replaces_manual');
        DB::transaction(function () use ($feed, $series, $replace, &$written) {
            // Sample prices from the install would mix with real ones in the trend.
            Price::where('mineral_id', $feed->mineral_id)->where('sample', true)->delete();
            foreach ($series as $date => $value) {
                $amount = round($value * $feed->factor, 4);
                $existing = Price::where('mineral_id', $feed->mineral_id)->whereDate('recorded_on', $date)->first();
                if ($existing && $existing->created_by !== null && ! $replace) {
                    continue; // typed in by staff: theirs stands
                }
                if ($existing && abs($existing->amount - $amount) < 0.00005 && $existing->unit === $feed->unit && $existing->basis === $feed->basis) {
                    continue;
                }
                Price::updateOrCreate(['mineral_id' => $feed->mineral_id, 'recorded_on' => $date], [
                    'amount' => $amount, 'unit' => $feed->unit, 'basis' => $feed->basis, 'source' => self::CREDIT[$feed->source],
                    'sample' => false, 'created_by' => null, 'updated_by' => null,
                ]);
                $written++;
            }
            $lastDate = array_key_last($series);
            $feed->update(['last_success_at' => now(), 'last_amount' => round($series[$lastDate] * $feed->factor, 4), 'last_recorded_on' => $lastDate, 'last_error' => null, 'last_error_at' => null]);
        });

        return $written;
    }
}
