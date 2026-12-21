@php [$min, $max] = $limits; $err = fn ($k) => $errors->first($k); @endphp

<div>
    @if ($own)
        <p class="text-sm text-muted-foreground">{{ __('This is your offer. Orders arrive under') }} <a href="{{ route('dashboard.orders') }}">{{ __('Orders') }}</a> {{ __('in your dashboard.') }}</p>
    @elseif (! $listing->takesOrders())
        <p class="text-sm text-muted-foreground">{{ __(':value You can still send an enquiry.', ['value' => $listing->paused_at ? __('The seller has paused new orders.') : 'This offer is not taking orders.']) }}</p>
    @else
        <form wire:submit="place" class="grid gap-4" novalidate>
            <x-ui.field :label="__('Quantity (:price_unit)', ['price_unit' => $listing->price_unit])" for="so-qty" :error="$err('quantity')"
                :hint="($min > 0 ? __('From ').$listing->quantityLabel($min) : __('Any amount')).($max !== null ? ' to '.$listing->quantityLabel($max) : '').'.'">
                <x-ui.number-input id="so-qty" wire:model.live.blur="quantity" :decimals="3" :invalid="(bool) $err('quantity')" />
            </x-ui.field>

            @unless ($priceFixed)
                <x-ui.field :label="__('Your price per ').$listing->price_unit.' ('.($listing->currency ?: setting('formats.currency')).')'" for="so-price" :error="$err('price')"
                    :hint="$listing->price_minor !== null ? __('Asking ').$listing->priceLabel().__('. The seller can accept or counter.') : __('The seller invites offers.')">
                    <x-ui.money-input id="so-price" wire:model.live.blur="price" :currency="$listing->currency ?: setting('formats.currency')" :invalid="(bool) $err('price')" />
                </x-ui.field>
            @endunless

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field :label="__('Payment method')" for="so-pay" :error="$err('payment_method')">
                    <x-ui.select id="so-pay" wire:model="paymentMethod" :options="array_intersect_key(App\Support\Lists\Lists::names('payment-methods'), array_flip($listing->payment_methods ?? []))" />
                </x-ui.field>
                <x-ui.field :label="__('Handover')" for="so-handover" :error="$err('handover')">
                    <x-ui.select id="so-handover" wire:model="handover" :options="array_intersect_key(App\Models\Listing::FULFILMENT, array_flip($listing->fulfilment ?? []))" />
                </x-ui.field>
            </div>

            <x-ui.field :label="__('Days to inspect after handover')" for="so-days" class="max-w-56" :error="$err('inspection_days')" :hint="__('The order completes when you confirm receipt, or when these days pass without a dispute.')">
                <x-ui.select id="so-days" wire:model="inspectionDays" :options="collect([0, 1, 2, 3, 5, 7, 10, 14, 21, 30])->mapWithKeys(fn ($d) => [(string) $d => $d === 0 ? 'None' : $d.' '.Str::plural('day', $d)])->all()" />
            </x-ui.field>

            <x-ui.field :label="__('Message to the seller')" for="so-note" :hint="__('Optional. Delivery address, sampling, timing.')" :error="$err('body')">
                <x-ui.textarea id="so-note" wire:model="note" rows="3" maxlength="2000" />
            </x-ui.field>

            @if ($total)
                <p class="flex items-baseline justify-between rounded border border-border-soft bg-card-head px-3 py-2">
                    <span class="text-sm text-muted-foreground">{{ __('Total') }}</span> <b class="font-mono text-lg">{{ $total }}</b>
                </p>
            @endif

            @error('status') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror

            @auth
                <x-ui.button type="submit" ping wire:loading.attr="disabled" wire:target="place"><x-ui.icon name="shopping-cart" /> {{ __('Place order') }}</x-ui.button>
            @else
                <x-ui.button :href="route('login')"><x-ui.icon name="log-in" /> {{ __('Sign in to order') }}</x-ui.button>
            @endauth
            <p class="text-[13px] text-muted-foreground">{{ __('Placing an order asks the seller to agree these terms. Nothing is binding until you both accept the same terms. Then you pay the seller by bank transfer or card to the details they give on the order, and record the payment there; the seller confirms it arrived before handing over.') }}</p>
        </form>
    @endif
</div>
