@php
    use App\Support\Format;
    use App\Support\HomeContent;
    $status = HomeContent::priceStatus();
@endphp

<x-layouts::app :title="__('Mineral prices')"
    :description="__('Indicative global prices for the minerals found in Uganda, with unit, 30-day change and trend.')">
    <x-apx.page-header :title="__('Prices')" :eyebrow="__('Atlas')"
        :lead="__('Indicative global prices for the commodities in Uganda\'s inventory. Every price shows its unit, source and time.')" />

    <div class="mx-auto max-w-[1240px] space-y-4 px-[max(16px,3vw)] pb-12">
        <div class="overflow-x-auto rounded border border-border bg-card shadow-panel">
            <table class="w-full border-collapse text-[15px]">
                <thead>
                    <tr class="bg-card-head text-left text-[13px] text-muted-foreground">
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Commodity') }}</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">{{ __('Price') }}</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">{{ __('30 days') }}</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 font-semibold max-sm:hidden">{{ __('Trend') }}</th>
                        <th scope="col" class="border-b-2 border-border px-[15px] py-2.5 font-semibold max-md:hidden">{{ __('Source') }}</th>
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
                                <td class="whitespace-nowrap px-[15px] py-2.5 text-right font-mono"><x-apx.price-flag :m="$m" class="mr-1.5 align-[1px] font-sans" />{{ HomeContent::price($m['price'], $m['unit']) }}</td>
                                <td class="whitespace-nowrap px-[15px] py-2.5 text-right font-mono"><x-apx.change :value="$m['change']" /></td>
                                <td class="px-[15px] py-2.5 max-sm:hidden">
                                    @if ($path = HomeContent::trend($m['history']))
                                        <svg viewBox="0 0 110 30" class="block h-[30px] w-[110px]" role="img" aria-label="30-day trend, {{ $up ? 'up' : 'down' }}">
                                            <path d="{{ $path }}" fill="none" stroke-width="1.6" class="{{ $up ? 'stroke-up' : 'stroke-down' }}" />
                                        </svg>
                                    @endif
                                </td>
                                <td class="px-[15px] py-2.5 text-sm text-muted-foreground max-md:hidden">
                                    {{ HomeContent::priceNote($m) }}
                                </td>
                            @else
                                <td colspan="4" class="px-[15px] py-2.5 text-right text-sm text-muted-foreground md:text-left">{{ __('No market feed: priced by agreement') }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($status['sample'])
            <x-apx.sample-notice>
                {{ __('Some prices are samples, not market data. Each price shows its source, basis and date. Prices are indicative and are not an offer to buy or sell.') }}
            </x-apx.sample-notice>
        @else
            <p class="text-sm text-muted-foreground">{{ __('Prices in US dollars, entered by the :value team from the source shown. Indicative only: not an offer to buy or sell.', ['value' => config('app.name')]) }}</p>
        @endif
        <p class="text-sm text-muted-foreground">
            {{ __('“Out of date” marks a price not updated for more than :stale_hours hours after its day; it is the last known price. A “Manual quote” is set by our team for a limited time and has no 30-day change.', ['stale_hours' => setting('prices.stale_hours')]) }}
        </p>
    </div>
</x-layouts::app>
