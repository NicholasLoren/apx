{{--
    APX · Price ticker strip: the latest price of each mineral (Dashboard → Prices).
    Drifts slowly and loops for ever (resources/js/ticker.js); stops while the
    pointer is over it or it has focus, and for reduced motion. It stays a
    normal scroll box: swipe, trackpad, arrow keys or drag with the mouse.
    When a live feed (FR-30) arrives this becomes a Livewire component with
    wire:poll and the cells flash on change.
--}}
@props(['items'])

<section class="border-b border-border bg-card" aria-label="{{ __('Commodity prices') }}">
    <div class="mx-auto flex max-w-[1240px] items-stretch">
        @php $status = \App\Support\HomeContent::priceStatus(); @endphp
        <span class="flex flex-none items-center border-r border-border-soft px-4 text-[13px] text-muted-foreground">
            {{ $status['sample'] ? __('Sample prices, not live') : ($status['date'] ? __('Prices as of ').\App\Support\Format::date(\Carbon\Carbon::parse($status['date'])) : __('Prices')) }}
        </span>
        <div x-data="apxTicker" x-ref="box" tabindex="0" aria-label="{{ __('Commodity prices, scroll sideways for more') }}"
             class="apx-ticker apx-no-scrollbar relative min-w-0 flex-1 overflow-x-auto focus-visible:outline-offset-[-2px]">
            <div x-ref="track" class="flex w-max items-stretch">
                @foreach ($items as $m)
                    <div class="grid flex-none grid-cols-[auto_auto] items-baseline gap-x-2.5 border-r border-border-soft px-4 py-2 text-[13px]">
                        <b class="col-span-full font-semibold text-muted-foreground">{{ \Illuminate\Support\Str::before($m['name'], ' (') }}</b>
                        <span class="font-mono text-[15px] text-foreground">{{ \App\Support\HomeContent::price($m['price'], $m['unit']) }}</span>
                        <x-apx.change :value="$m['change']" />
                        <x-apx.price-flag :m="$m" class="col-span-full justify-self-start" />
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
