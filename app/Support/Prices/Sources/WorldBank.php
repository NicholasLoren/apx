<?php

namespace App\Support\Prices\Sources;

use App\Support\Prices\XlsxReader;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The World Bank's monthly commodity prices, "the Pink Sheet" (free, CC BY 4.0): one
 * workbook, a column per commodity ("Copper", "Tin", "Gold", "Iron ore, cfr spot"), a row
 * per month ("2026M11"), in nominal US dollars. Each value is the month's average, so it is
 * stored on the month's last day. The workbook's address changes with each release: the
 * one in Settings → Prices is tried first, then the link on the Commodity Markets page.
 */
class WorldBank implements PriceSource
{
    public const PAGE = 'https://www.worldbank.org/en/research/commodity-markets';

    public const DEFAULT_URL = 'https://thedocs.worldbank.org/en/doc/74e8be41ceb20fa0da750cda2f6b9e4e-0050012026/related/CMO-Historical-Data-Monthly.xlsx';

    /** Months of history kept in step with the workbook, so trends have something to show. */
    public const MONTHS = 24;

    public function ready(): bool
    {
        return true;
    }

    public function fetch(array $symbols): array
    {
        $rows = $this->rows();
        $names = $this->names($rows);
        $out = [];
        foreach ($symbols as $symbol) {
            $column = array_search(mb_strtolower(trim($symbol)), array_map(fn ($n) => mb_strtolower(trim($n)), $names), true);
            if ($column === false) {
                continue;
            }
            $series = [];
            foreach ($rows as $n => $cells) {
                if (! preg_match('/^(\d{4})M(\d{2})$/', $cells['A'] ?? '', $m) || ! is_numeric($cells[$column] ?? null)) {
                    continue;
                }
                $series[Carbon::create((int) $m[1], (int) $m[2], 1)->endOfMonth()->toDateString()] = (float) $cells[$column];
            }
            ksort($series);
            if ($series) {
                $out[$symbol] = array_slice($series, -self::MONTHS, null, true);
            }
        }

        return $out;
    }

    /**
     * The commodity names: the first row naming two or more columns (row 5 today).
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array<string, string> column => name
     */
    private function names(array $rows): array
    {
        foreach ($rows as $cells) {
            unset($cells['A']);
            if (count($cells) >= 2) {
                return $cells;
            }
        }
        throw new PriceSourceException(__('The World Bank workbook has no commodity names. Its layout may have changed.'));
    }

    /** @return array<int, array<string, string>> */
    private function rows(): array
    {
        return Cache::remember('prices:worldbank:rows', now()->addHours(6), function () {
            $path = $this->download();
            try {
                $rows = XlsxReader::sheet($path, 'Monthly Prices');
                // Keep the names and the last three years: the full sheet goes back to 1960.
                $months = array_filter($rows, fn ($cells) => preg_match('/^\d{4}M\d{2}$/', $cells['A'] ?? ''));

                return [0 => $this->names($rows)] + array_slice($months, -36, null, true);
            } catch (Throwable $e) {
                throw new PriceSourceException(__('The World Bank workbook could not be read: :error', ['error' => $e->getMessage()]));
            } finally {
                @unlink($path);
            }
        });
    }

    private function download(): string
    {
        // The address in Settings first, then the one linked on the Commodity Markets page.
        $configured = setting('prices.worldbank_url') ?: self::DEFAULT_URL;
        if ($path = $this->get($configured)) {
            return $path;
        }
        $found = $this->discover();
        if ($found && $found !== $configured && ($path = $this->get($found))) {
            return $path;
        }
        throw new PriceSourceException(__('The World Bank workbook could not be downloaded. Put its current address in Settings → Prices (it is linked as "Monthly prices" on :page).', ['page' => self::PAGE]));
    }

    /** Download a workbook to a temporary file, or null if it is not there. */
    private function get(string $url): ?string
    {
        try {
            $response = Http::timeout(60)->connectTimeout(10)->get($url);
        } catch (ConnectionException) {
            return null;
        }
        if (! $response->successful() || ! str_starts_with($response->body(), 'PK')) {
            return null; // not a workbook (an error page, a moved file)
        }
        $path = tempnam(sys_get_temp_dir(), 'apx-wb');
        file_put_contents($path, $response->body());

        return $path;
    }

    /** The workbook's current address, read from the Commodity Markets page. */
    private function discover(): ?string
    {
        try {
            $html = Http::timeout(30)->connectTimeout(10)->get(self::PAGE)->body();
        } catch (ConnectionException) {
            return null;
        }

        return preg_match('~https?://[^"\'\s]+CMO-Historical-Data-Monthly\.xlsx~i', $html, $m) ? html_entity_decode($m[0]) : null;
    }
}
