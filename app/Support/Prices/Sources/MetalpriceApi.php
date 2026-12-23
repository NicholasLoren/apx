<?php

namespace App\Support\Prices\Sources;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** MetalpriceAPI latest rates (https://metalpriceapi.com/documentation). Codes: XAU, XCU, XSN, XCO, XLI … */
class MetalpriceApi extends RatesApi
{
    protected function key(): ?string
    {
        return setting('prices.metalpriceapi_key');
    }

    protected function request(array $symbols): Response
    {
        return Http::timeout(20)->connectTimeout(5)->acceptJson()->withHeaders(['X-API-KEY' => (string) $this->key()])
            ->get('https://api.metalpriceapi.com/v1/latest', ['base' => 'USD', 'currencies' => implode(',', $symbols)]);
    }
}
