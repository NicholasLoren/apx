{{--
    APX · Mineral atlas table with group tabs (Alpine; no server round trip, NFR-12).
    Rows render server-side for search engines; tabs only hide rows.
    Sparklines draw when the table scrolls into view.
    `selected` sets the first tab; with `sync`, the tab is kept in the URL (?group=) so a filtered view can be shared (NFR-11).
--}}
@props(['minerals', 'groups', 'selected' => 'all', 'sync' => false])

@php
    $counts = ['all' => count($minerals)] + collect($minerals)->countBy('group')->all();
@endphp

<div {{ $attributes->class('rounded border border-border bg-card shadow-panel') }}
     x-data="{ group: @js($selected), drawn: false }"
     @if ($sync) x-effect="const u = new URL(location); group === 'all' ? u.searchParams.delete('group') : u.searchParams.set('group', group); history.replaceState(history.state, '', u)" @endif
     x-intersect.once.margin.-15%="drawn = true"
     @apx-find-mineral.window="
        group = 'all';
        $nextTick(() => {
            const row = [...$el.querySelectorAll('tr[data-mineral]')].find(r => r.dataset.mineral === $event.detail.name);
            $el.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            if (row) { row.classList.remove('animate-highlight'); void row.offsetWidth; row.classList.add('animate-highlight') }
        })">
    <x-ui.tabs model="group" :selected="$selected" :items="$groups" :counts="$counts" :label="__('Mineral groups')" controls="atlas-rows"
               class="rounded-t border-b border-border bg-card-head px-[11px]" />

    <div id="atlas-rows" role="tabpanel" :aria-labelledby="'atlas-rows-tab-' + group" aria-labelledby="atlas-rows-tab-{{ $selected }}" class="relative overflow-x-auto">
        <table class="apx-table w-full border-collapse text-[15px] max-sm:block">
            <thead class="max-sm:hidden">
                <tr class="text-left text-[13px] text-muted-foreground">
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Mineral') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Main districts') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Stated resource') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Stage') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">{{ __('Price') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('30 days') }}</th>
                </tr>
            </thead>
            <tbody class="max-sm:block">
                @foreach ($minerals as $m)
                    @php
                        $stage = \App\Support\HomeContent::stage($m['stage']);
                        $up = ($m['change'] ?? 0) >= 0;
                    @endphp
                    <tr x-show="group === 'all' || group === '{{ $m['group'] }}'" @unless ($selected === 'all' || $selected === $m['group']) style="display: none" @endunless data-mineral="{{ $m['name'] }}"
                        class="max-sm:grid max-sm:gap-1 max-sm:border-b max-sm:border-border-soft max-sm:px-[15px] max-sm:py-3 [&>td]:max-sm:border-0 [&>td]:max-sm:p-0">
                        <td class="border-b border-border-soft px-[15px] py-2.5">
                            <a href="{{ route('atlas.show', $m['slug']) }}" class="font-bold text-foreground hover:text-link">{{ $m['name'] }}</a>
                            <span class="ml-1.5 text-[13px] text-muted-foreground">{{ $m['formula'] }}</span>
                        </td>
                        <td class="border-b border-border-soft px-[15px] py-2.5"><span class="text-muted-foreground sm:hidden">{{ __('Districts:') }} </span>{{ $m['districts'] }}</td>
                        <td class="border-b border-border-soft px-[15px] py-2.5 text-sm tabular-nums"><span class="text-muted-foreground sm:hidden">{{ __('Resource:') }} </span>{{ $m['resource'] }}</td>
                        <td class="border-b border-border-soft px-[15px] py-2.5"><x-ui.badge :variant="$stage['variant']">{{ $stage['label'] }}</x-ui.badge></td>
                        <td class="whitespace-nowrap border-b border-border-soft px-[15px] py-2.5 font-mono sm:text-right">
                            @if ($m['price'] !== null)
                                <x-apx.price-flag :m="$m" class="mr-1 align-[1px] font-sans" />{{ \App\Support\HomeContent::price($m['price'], $m['unit']) }} <x-apx.change :value="$m['change']" />
                            @else
                                <span class="text-[13px] text-muted-foreground">{{ __('No market feed') }}</span>
                            @endif
                        </td>
                        <td class="border-b border-border-soft px-[15px] py-2.5">
                            @if ($path = \App\Support\HomeContent::trend($m['history']))
                                <svg viewBox="0 0 110 30" class="block h-[30px] w-[110px]" role="img" aria-label="30-day trend, {{ $up ? 'up' : 'down' }}">
                                    <path d="{{ $path }}" fill="none" stroke-width="1.6" stroke-linejoin="round"
                                          pathLength="1" stroke-dasharray="1" :stroke-dashoffset="drawn ? 0 : 1" stroke-dashoffset="0"
                                          class="transition-[stroke-dashoffset] duration-[1100ms] ease-out-expo {{ $up ? 'stroke-up' : 'stroke-down' }}"/>
                                </svg>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-b border-t border-border bg-card-head px-[15px] py-2.5 text-[13px] text-muted-foreground">
        {{ __('Resource figures come from the APXTRACT planning inventory and get a cited source before launch. :value', ['value' => \App\Support\HomeContent::priceStatus()['sample'] ? __('Some prices are samples.') : 'Prices are indicative, in US dollars.']) }}
    </div>
</div>
