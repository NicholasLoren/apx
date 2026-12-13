{{--
    APX · Mineral atlas table with group tabs (Alpine; no server round trip, NFR-12).
    Rows render server-side for search engines; tabs only hide rows.
    Sparklines draw when the table scrolls into view.
--}}
@props(['minerals', 'groups'])

<div {{ $attributes->class('rounded border border-border bg-card shadow-panel') }}
     x-data="{ group: 'all', drawn: false }"
     x-intersect.once.margin.-15%="drawn = true"
     @apx-find-mineral.window="
        group = 'all';
        $nextTick(() => {
            const row = [...$el.querySelectorAll('tr[data-mineral]')].find(r => r.dataset.mineral === $event.detail.name);
            $el.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            if (row) { row.classList.remove('animate-highlight'); void row.offsetWidth; row.classList.add('animate-highlight') }
        })">
    <div class="apx-no-scrollbar flex gap-0.5 overflow-x-auto border-b border-border bg-card-head px-[15px]" role="tablist" aria-label="Mineral groups"
         @keydown.right.prevent="$focus.wrap().next(); $focus.focused().click()" @keydown.left.prevent="$focus.wrap().prev(); $focus.focused().click()">
        @foreach ($groups as $key => $label)
            <button type="button" role="tab" @click="group = '{{ $key }}'" :aria-selected="(group === '{{ $key }}').toString()"
                    aria-selected="{{ $key === 'all' ? 'true' : 'false' }}" :tabindex="group === '{{ $key }}' ? 0 : -1"
                    class="-mb-px h-11 flex-none rounded-t border border-b-0 border-transparent px-3.5 font-medium text-link aria-selected:border-border aria-selected:bg-card aria-selected:font-bold aria-selected:text-foreground">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="relative overflow-x-auto">
        <table class="apx-table w-full border-collapse text-[15px] max-sm:block">
            <thead class="max-sm:hidden">
                <tr class="text-left text-[13px] text-muted-foreground">
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">Mineral</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">Main districts</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">Stated resource</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">Stage</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">Price</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">30 days</th>
                </tr>
            </thead>
            <tbody class="max-sm:block">
                @foreach ($minerals as $m)
                    @php
                        $stage = \App\Support\HomeContent::stage($m['stage']);
                        $up = ($m['change'] ?? 0) >= 0;
                    @endphp
                    <tr x-show="group === 'all' || group === '{{ $m['group'] }}'" data-mineral="{{ $m['name'] }}"
                        class="max-sm:grid max-sm:gap-1 max-sm:border-b max-sm:border-border-soft max-sm:px-[15px] max-sm:py-3 [&>td]:max-sm:border-0 [&>td]:max-sm:p-0">
                        <td class="border-b border-border-soft px-[15px] py-2.5">
                            <span class="font-bold">{{ $m['name'] }}</span>
                            <span class="ml-1.5 text-[13px] text-muted-foreground">{{ $m['formula'] }}</span>
                        </td>
                        <td class="border-b border-border-soft px-[15px] py-2.5"><span class="text-muted-foreground sm:hidden">Districts: </span>{{ $m['districts'] }}</td>
                        <td class="border-b border-border-soft px-[15px] py-2.5 text-sm tabular-nums"><span class="text-muted-foreground sm:hidden">Resource: </span>{{ $m['resource'] }}</td>
                        <td class="border-b border-border-soft px-[15px] py-2.5"><x-ui.badge :variant="$stage['variant']">{{ $stage['label'] }}</x-ui.badge></td>
                        <td class="whitespace-nowrap border-b border-border-soft px-[15px] py-2.5 font-mono sm:text-right">
                            @if ($m['price'] !== null)
                                {{ \App\Support\HomeContent::price($m['price'], $m['unit']) }} <x-apx.change :value="$m['change']" />
                            @else
                                <span class="text-[13px] text-muted-foreground">No market feed</span>
                            @endif
                        </td>
                        <td class="border-b border-border-soft px-[15px] py-2.5">
                            @if ($m['price'] !== null)
                                <svg viewBox="0 0 110 30" class="block h-[30px] w-[110px]" role="img" aria-label="30-day trend, {{ $up ? 'up' : 'down' }}">
                                    <path d="{{ \App\Support\HomeContent::trend($m['name'], $up) }}" fill="none" stroke-width="1.6" stroke-linejoin="round"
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
        Resource figures come from the APXTRACT planning inventory and get a cited source before launch. Prices are samples.
    </div>
</div>
