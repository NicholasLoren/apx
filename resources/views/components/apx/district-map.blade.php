{{--
    APX · District map (FR-23). One marker per district at its approximate centre,
    from OpenStreetMap; it marks a district, never a deposit or licence.
    The map images come from OpenStreetMap's tile servers, so nothing loads until the
    visitor allows maps (D-17): before that a panel explains and offers to switch maps on.
    Leaflet and the tiles load when the map nears the viewport (D-05). The list below the
    map carries the same links for keyboards, screen readers and visitors without maps.

    points: list of {name, slug, lat, lng, url, minerals: list<{name, url}>, selected?: bool}
--}}
@props(['points', 'label' => 'Map of Uganda with districts where minerals are recorded'])

@php $allowed = app(\App\Support\CookieConsent::class)->allows('maps'); @endphp

<div {{ $attributes->class('rounded border border-border bg-card shadow-panel') }}
     x-data="districtMap(@js(array_values($points)), @js($label), @js($allowed))" x-intersect.once.margin.200px="seen()">
    <div class="relative h-[360px] overflow-hidden rounded-t bg-muted sm:h-[440px]">
        <div x-ref="stage" class="absolute inset-0 z-0" role="region" aria-label="{{ $label }}"></div>

        <div x-show="! allowed" @if ($allowed) style="display: none" @endif
             class="absolute inset-0 z-10 grid place-items-center p-6 text-center">
            <div class="max-w-md">
                <x-ui.icon name="map" class="mx-auto size-8 text-muted-foreground" />
                <p class="mt-3 font-semibold">{{ __('The map uses images from OpenStreetMap') }}</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ __('Showing it sends your IP address and browser details to the OpenStreetMap Foundation. No cookies are set.') }}
                    <a href="{{ route('cookies') }}">{{ __('Read about cookies') }}</a>.
                </p>
                <x-ui.button class="mt-4" variant="default" @click="allow()"><x-ui.icon name="map" /> {{ __('Show the map') }}</x-ui.button>
                <p class="mt-2 text-[13px] text-muted-foreground">{{ __('You can turn maps off again in') }} <i>{{ __('Cookie settings') }}</i>.</p>
            </div>
        </div>

        <p x-cloak x-show="allowed && state === 'loading'" class="absolute inset-0 z-10 grid place-items-center text-sm text-muted-foreground" role="status">{{ __('Loading the map…') }}</p>
        <p x-cloak x-show="state === 'failed'" class="absolute inset-0 z-10 grid place-items-center p-6 text-center text-sm text-muted-foreground" role="alert">
            {{ __('The map could not load. The districts are listed below.') }}
        </p>
    </div>

    <details class="group border-t border-border">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-[15px] text-sm hover:bg-card-head">
            <span><b class="font-semibold">{{ __(':value :value2 on the map', ['value' => count($points), 'value2' => Str::plural('district', count($points))]) }}</b> <span class="text-muted-foreground">{{ __('· approximate centres, not deposit locations') }}</span></span>
            <x-ui.icon name="chevron-down" class="size-4 text-muted-foreground transition-transform group-open:rotate-180" />
        </summary>
        <ul class="grid gap-x-6 gap-y-2 px-[15px] pb-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($points as $p)
                <li>
                    <a href="{{ $p['url'] }}" class="font-semibold">{{ $p['name'] }}</a>
                    @if ($p['minerals'])
                        <span class="text-muted-foreground">·
                            @foreach ($p['minerals'] as $m)<a href="{{ $m['url'] }}" class="text-muted-foreground">{{ $m['name'] }}</a>{{ $loop->last ? '' : ', ' }}@endforeach
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </details>
</div>
