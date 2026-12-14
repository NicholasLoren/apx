@php use App\Support\HomeContent; @endphp

<x-layouts::app title="Mineral prices"
    description="Indicative global prices for the minerals found in Uganda, with unit, 30-day change and trend.">
    <x-apx.page-header title="Prices" eyebrow="Atlas"
        lead="Indicative global prices for the commodities in Uganda's inventory. Every price shows its unit, source and time." />

    <div class="mx-auto max-w-[1240px] space-y-4 px-[max(16px,3vw)] pb-12">
        <div class="overflow-x-auto rounded border border-border bg-card shadow-panel">
            <table class="w-full border-collapse text-[15px]">
                <thead>
                    <tr class="bg-card-head text-left text-[13px] text-muted-foreground">
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 font-semibold">Commodity</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">Price</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">30 days</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 font-semibold max-sm:hidden">Trend</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 font-semibold max-md:hidden">Source</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($minerals as $m)
                        @php $up = ($m['change'] ?? 0) >= 0; @endphp
                        <tr class="border-b border-border-soft last:border-0">
                            <th scope="row" class="px-[15px] py-2.5 text-left font-normal">
                                <a href="{{ route('atlas.show', $m['slug']) }}" class="font-bold text-foreground hover:text-link">{{ $m['name'] }}</a>
                                <span class="ml-1.5 text-[13px] text-muted-foreground">{{ $m['formula'] }}</span>
                            </th>
                            @if ($m['price'] !== null)
                                <td class="whitespace-nowrap px-[15px] py-2.5 text-right font-mono">{{ HomeContent::price($m['price'], $m['unit']) }}</td>
                                <td class="whitespace-nowrap px-[15px] py-2.5 text-right font-mono"><x-apx.change :value="$m['change']" /></td>
                                <td class="px-[15px] py-2.5 max-sm:hidden">
                                    <svg viewBox="0 0 110 30" class="block h-[30px] w-[110px]" role="img" aria-label="30-day trend, {{ $up ? 'up' : 'down' }}">
                                        <path d="{{ HomeContent::trend($m['name'], $up) }}" fill="none" stroke-width="1.6" class="{{ $up ? 'stroke-up' : 'stroke-down' }}" />
                                    </svg>
                                </td>
                                <td class="px-[15px] py-2.5 text-sm text-muted-foreground max-md:hidden">Sample</td>
                            @else
                                <td colspan="4" class="px-[15px] py-2.5 text-right text-sm text-muted-foreground md:text-left">No market feed: priced by agreement</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-apx.sample-notice>
            Sample prices, not live. The price feed (P2, FR-30) refreshes from a licensed source, shows the source and time of each price, and flags any price older than 24 hours as stale.
            Prices are indicative and are not an offer to buy or sell.
        </x-apx.sample-notice>
    </div>
</x-layouts::app>
