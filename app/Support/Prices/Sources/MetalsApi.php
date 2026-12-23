<?php

namespace App\Support\Prices\Sources;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Metals-API latest rates (https://metals-api.com/documentation). Codes: XAU, XCU, TIN, LCO, TUNGSTEN … */
class MetalsApi extends RatesApi
{
    protected function key(): ?string
    {
        return setting('prices.metals_api_key');
    }

    protected function request(array $symbols): Response
    {
        return Http::timeout(20)->connectTimeout(5)->acceptJson()
            ->get('https://metals-api.com/api/latest', ['access_key' => $this->key(), 'base' => 'USD', 'symbols' => implode(',', $symbols)]);
    }
}
