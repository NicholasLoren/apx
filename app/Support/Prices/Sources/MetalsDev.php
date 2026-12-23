<?php

namespace App\Support\Prices\Sources;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Metals.dev latest prices (https://metals.dev/docs): USD per unit in `metals`, keyed by
 * name (gold, copper, lme_copper …). Asked in metric tonnes for industrial metals and troy
 * ounces for precious ones would need two calls, so one call in troy ounces is made and the
 * feed's factor converts (troy ounces in a tonne: 32,150.7466).
 */
class MetalsDev implements PriceSource
{
    public function ready(): bool
    {
        return filled(setting('prices.metals_dev_key'));
    }

    public function fetch(array $symbols): array
    {
        if (! $this->ready()) {
            throw new PriceSourceException(__('Add the API key in Settings → Prices first.'));
        }
        try {
            $response = Http::timeout(20)->connectTimeout(5)->acceptJson()
                ->get('https://api.metals.dev/v1/latest', ['api_key' => setting('prices.metals_dev_key'), 'currency' => 'USD', 'unit' => 'toz']);
        } catch (ConnectionException $e) {
            throw new PriceSourceException(__('Could not reach the price service: :error', ['error' => Str::limit($e->getMessage(), 150)]));
        }
        $json = (array) $response->json();
        if (($json['status'] ?? null) !== 'success' || ! is_array($json['metals'] ?? null)) {
            throw new PriceSourceException(Str::limit((string) ($json['error_message'] ?? __('The price service answered with an error (HTTP :status).', ['status' => $response->status()])), 200));
        }
        $stamp = $json['timestamps']['metal'] ?? $json['timestamp'] ?? null;
        $date = $stamp ? substr((string) $stamp, 0, 10) : today()->toDateString();
        $out = [];
        foreach ($symbols as $symbol) {
            $value = $json['metals'][$symbol] ?? null;
            if (is_numeric($value) && $value > 0) {
                $out[$symbol] = [$date => (float) $value];
            }
        }

        return $out;
    }
}
