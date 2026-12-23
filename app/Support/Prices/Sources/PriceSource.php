<?php

namespace App\Support\Prices\Sources;

/** A place prices come from automatically (FR-34). */
interface PriceSource
{
    /** Whether it has what it needs (an API key) to be asked. */
    public function ready(): bool;

    /**
     * Prices for these symbols, in USD per the provider's own unit.
     *
     * @param  list<string>  $symbols
     * @return array<string, array<string, float>> symbol => [Y-m-d => price]; a symbol the provider did not return is left out
     *
     * @throws PriceSourceException
     */
    public function fetch(array $symbols): array;
}
