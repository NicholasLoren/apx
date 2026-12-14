{{--
    APX · Price ticker strip. Static sample prices until the price feed (FR-30/31)
    exists; then this becomes a Livewire component with wire:poll and the cells
    flash on change. Scrolls sideways on narrow screens; never auto-scrolls.
--}}
@props(['items'])

<section class="border-b border-border bg-card" aria-label="Commodity prices">
    <div class="apx-no-scrollbar relative mx-auto flex max-w-[1240px] items-stretch overflow-x-auto focus-visible:outline-offset-[-2px]" tabindex="0" aria-label="Commodity prices, scroll sideways for more">
        <span class="flex flex-none items-center border-r border-border-soft px-4 text-[13px] text-muted-foreground">Sample prices, not live</span>
        @foreach ($items as $m)
            <div class="grid flex-none grid-cols-[auto_auto] items-baseline gap-x-2.5 border-r border-border-soft px-4 py-2 text-[13px]">
                <b class="col-span-full font-semibold text-muted-foreground">{{ \Illuminate\Support\Str::before($m['name'], ' (') }}</b>
                <span class="font-mono text-[15px] text-foreground">{{ \App\Support\HomeContent::price($m['price'], $m['unit']) }}</span>
                <x-apx.change :value="$m['change']" />
            </div>
        @endforeach
    </div>
</section>
