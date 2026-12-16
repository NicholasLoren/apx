{{--
    APX · Price flag (FR-31, FR-33): says when a shown price is a manual quote or
    out of date, in words, so the state never rests on colour. Renders nothing
    for a current market price. Takes an atlas mineral array (HomeContent::minerals()).
--}}
@props(['m'])

@if ($m['price'] !== null && ($m['priceQuote'] ?? false))
    <x-ui.badge variant="primary" {{ $attributes }} title="Set by the {{ config('app.name') }} team until {{ \App\Support\Format::date(\Carbon\Carbon::parse($m['quoteUntil'])) }}">Manual quote</x-ui.badge>
@elseif ($m['price'] !== null && ($m['priceStale'] ?? false))
    <x-ui.badge variant="outline" {{ $attributes }} title="Last updated {{ \App\Support\Format::date(\Carbon\Carbon::parse($m['priceDate'])) }}"><x-ui.icon name="clock" />Out of date</x-ui.badge>
@endif
