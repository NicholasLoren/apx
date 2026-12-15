{{--
    APX UI · Money input: a number input with the currency in front and the currency's
    decimals (UGX has none, USD has two). Livewire receives the plain amount ("1250000").

    <x-ui.money-input id="amount" wire:model.live.blur="amount" :currency="$currency" />
--}}
@props(['currency' => null])

@php
    $currency ??= setting('formats.currency', 'USD');
    $decimals = App\Models\Listing::CURRENCIES[$currency] ?? 2;
@endphp

<x-ui.number-input :prefix="$currency" :decimals="$decimals" {{ $attributes }} wire:key="money-{{ $currency }}-{{ $attributes->get('id') }}" />
