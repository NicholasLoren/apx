@php use App\Support\HomeContent; @endphp

<div class="mx-auto grid max-w-[1240px] gap-4 px-[max(16px,3vw)] pb-12">
    {{-- Category tabs --}}
    <div class="flex flex-wrap items-center gap-1 border-b border-border" role="group" aria-label="{{ __('Category') }}">
        @foreach (array_map('__', App\Livewire\Exchange\Offers::CATEGORIES) as $key => $label)
            @php $n = $key === 'all' ? array_sum($counts) : ($counts[$key] ?? 0); @endphp
            <button type="button" wire:click="$set('category', '{{ $key }}')" aria-pressed="{{ $category === $key ? 'true' : 'false' }}"
                    class="-mb-px flex min-h-11 cursor-pointer items-center gap-1.5 border-b-2 border-transparent px-3 text-[15px] font-semibold text-muted-foreground hover:text-foreground aria-pressed:border-primary aria-pressed:text-foreground">
                {{ $label }} <span class="font-mono text-xs">{{ $n }}</span>
            </button>
        @endforeach
        <a href="{{ route('services.index') }}" class="flex min-h-11 items-center gap-1.5 px-3 text-[15px] font-semibold text-muted-foreground hover:text-foreground hover:no-underline">
            {{ __('Services') }} <x-ui.icon name="arrow-up-right" class="size-3.5" />
        </a>
    </div>

    {{-- Filters (in the URL) --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_repeat(4,minmax(0,1fr))_auto] lg:items-end">
        <x-ui.search id="ex-q" :label="__('Search offers')" wire:model.live.debounce.300ms="search" />
        <x-ui.field :label="__('Mineral')" for="ex-mineral"><x-ui.select id="ex-mineral" wire:model.live="mineral" :options="['' => __('Any mineral')] + $minerals" /></x-ui.field>
        <x-ui.field :label="__('District')" for="ex-district"><x-ui.select id="ex-district" wire:model.live="district" :options="['' => __('Anywhere')] + $districts" /></x-ui.field>
        <x-ui.field :label="__('Payment')" for="ex-pay"><x-ui.select id="ex-pay" wire:model.live="payment" :options="['' => __('Any method')] + $payments" /></x-ui.field>
        <x-ui.field :label="__('Sort')" for="ex-sort"><x-ui.select id="ex-sort" wire:model.live="sort" :options="$sorts" /></x-ui.field>
        <x-ui.button variant="ghost" wire:click="clear">{{ __('Clear') }}</x-ui.button>
    </div>

    <div class="overflow-x-auto rounded border border-border bg-card shadow-panel" wire:loading.class="opacity-60">
        <table class="w-full border-collapse text-[15px] max-md:block">
            <caption class="sr-only">{{ __('Offers you can order now') }}</caption>
            <thead class="max-md:hidden">
                <tr class="text-left text-[13px] text-muted-foreground">
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Seller') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Offer') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 text-right font-semibold">{{ __('Price') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Available and limits') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5 font-semibold">{{ __('Payment') }}</th>
                    <th class="border-b-2 border-border px-[15px] py-2.5"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </thead>
            <tbody class="max-md:block">
                @forelse ($offers as $l)
                    @php
                        [$min, $max] = $l->orderLimits();
                        $ref = $l->type?->slug === 'equipment' ? null : collect($l->minerals)->map(fn ($m) => $references[$m->slug] ?? null)->first(fn ($m) => $m && $m['price'] !== null);
                    @endphp
                    <tr wire:key="offer-{{ $l->id }}" class="border-b border-border-soft align-top last:border-0 max-md:grid max-md:gap-2 max-md:px-[15px] max-md:py-3 [&>td]:max-md:p-0">
                        <td class="px-[15px] py-3 md:w-56">
                            <p class="font-semibold">{{ $l->owner?->name ?? 'Seller' }}</p>
                            @if ($l->owner && ($r = $records[$l->owner->id] ?? null)) <x-apx.trader-record :record="$r" compact class="mt-0.5" /> @endif
                        </td>
                        <td class="px-[15px] py-3">
                            <a href="{{ route('marketplace.show', $l->slug) }}" class="font-semibold text-foreground hover:text-link">{{ $l->title }}</a>
                            <p class="mt-1 flex flex-wrap items-center gap-1.5 text-[13px] text-muted-foreground">
                                <x-ui.badge :variant="$l->variant()">{{ $l->type?->name }}</x-ui.badge>
                                @foreach ($l->minerals->take(3) as $m) <span>{{ $m->name }}</span> @endforeach
                                @if ($l->district) <span><x-ui.icon name="map-pin" class="inline size-3" /> {{ $l->district->name }}</span> @endif
                            </p>
                        </td>
                        <td class="px-[15px] py-3 md:text-right">
                            <p class="font-mono font-semibold">{{ $l->priceLabel() }}</p>
                            @if ($l->negotiable) <p class="text-[13px] text-muted-foreground">{{ __('Negotiable') }}</p> @endif
                            @if ($ref)
                                <p class="text-[13px] text-muted-foreground" title="{{ HomeContent::priceNote($ref) }}">{{ __('Global :value: :value2', ['value' => strtolower($ref['name']), 'value2' => HomeContent::price($ref['price'], $ref['unit'])]) }}</p>
                            @endif
                        </td>
                        <td class="px-[15px] py-3 text-sm">
                            <p>{{ $l->quantity !== null ? $l->quantityLabel($l->quantity).' available' : __('Quantity on request') }}</p>
                            <p class="text-muted-foreground">{{ __('Order :value:value2', ['value' => $min > 0 ? $l->quantityLabel($min) : __('any amount'), 'value2' => $max !== null ? ' to '.$l->quantityLabel($max) : '']) }}</p>
                        </td>
                        <td class="px-[15px] py-3 text-sm">
                            <ul class="flex flex-wrap gap-1">
                                @foreach ($l->paymentMethodNames() as $name) <li><x-ui.badge variant="outline">{{ $name }}</x-ui.badge></li> @endforeach
                            </ul>
                        </td>
                        <td class="px-[15px] py-3 md:text-right">
                            <div class="flex gap-2 md:justify-end">
                                <x-ui.button size="sm" variant="default" :href="route('marketplace.show', $l->slug)">{{ __('View') }}</x-ui.button>
                                @if (auth()->id() !== $l->owner_id)
                                    <x-ui.button size="sm" :href="route('marketplace.show', $l->slug).'#order'">{{ __('Buy') }}</x-ui.button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="max-md:block"><td colspan="6" class="max-md:block">
                        <x-ui.empty icon="arrow-left-right" :title="__('No offers match')">
                            {{ __('Try another category or clear the filters. Selling?') }} <a href="{{ route('exchange.sell') }}">{{ __('Post an offer') }}</a>.
                        </x-ui.empty>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($offers->hasPages()) <x-ui.pager :rows="$offers" :sizes="false" /> @endif

    <x-apx.sample-notice>
        {{ __('Offers are checked by our moderators before they go live. Global prices are references, not the offer\'s price. Buyers pay sellers by bank transfer or card and record the payment on the order; the seller confirms it arrived before handing over. :value does not hold the money.', ['value' => config('app.name')]) }}
    </x-apx.sample-notice>
</div>
