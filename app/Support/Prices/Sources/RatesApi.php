<?php

namespace App\Support\Prices\Sources;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Metals-API and MetalpriceAPI answer alike: `rates` in units of metal per 1 USD, and
 * "USD<code>" keys holding USD per unit for some codes. USD<code> is used when given,
 * otherwise 1 / rate. Units are the provider's (troy ounce, ounce, tonne …); the feed's
 * factor converts them (FR-34).
 */
abstract class RatesApi implements PriceSource
{
    abstract protected function key(): ?string;

    /** @param list<string> $symbols */
    abstract protected function request(array $symbols): Response;

    public function ready(): bool
    {
        return filled($this->key());
    }

    public function fetch(array $symbols): array
    {
        if (! $this->ready()) {
            throw new PriceSourceException(__('Add the API key in Settings → Prices first.'));
        }
        try {
            $response = $this->request(array_values(array_unique($symbols)));
        } catch (ConnectionException $e) {
            throw new PriceSourceException(__('Could not reach the price service: :error', ['error' => Str::limit($e->getMessage(), 150)]));
        }
        $json = (array) $response->json();
        // Metals-API puts some errors inside "data" with HTTP 200.
        foreach ([$json, (array) ($json['data'] ?? [])] as $part) {
            if (($part['success'] ?? true) === false) {
                throw new PriceSourceException(Str::limit((string) ($part['error']['info'] ?? $part['error']['type'] ?? __('The price service refused the request.')), 200));
            }
        }
        if (! $response->successful() || ! is_array($json['rates'] ?? null)) {
            throw new PriceSourceException(__('The price service answered with an error (HTTP :status).', ['status' => $response->status()]));
        }
        $date = isset($json['timestamp']) ? date('Y-m-d', (int) $json['timestamp']) : ($json['date'] ?? today()->toDateString());
        $out = [];
        foreach ($symbols as $symbol) {
            $direct = $json['rates']['USD'.$symbol] ?? null;
            $rate = $json['rates'][$symbol] ?? null;
            $usd = is_numeric($direct) && $direct > 0 ? (float) $direct : (is_numeric($rate) && $rate > 0 ? 1 / (float) $rate : null);
            if ($usd !== null) {
                $out[$symbol] = [$date => $usd];
            }
        }

        return $out;
    }
}
