<x-layouts::app :title="__('P2P exchange: buy ore, tailings and equipment')"
    :description="__('Order Ugandan ore, concentrate, tailings and mining equipment from checked sellers. Agree price, quantity and handover in the order chat.')">
    <x-apx.page-header :title="__('P2P exchange')" :eyebrow="__('Buy')"
        :lead="__('Compare offers from checked sellers, order within their terms, and agree the final price, quantity and handover with them in the order chat.')">
        <x-slot:actions>
            <div class="inline-flex rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Buy or sell') }}">
                <a href="{{ route('exchange.index') }}" aria-current="page" class="rounded-[3px] bg-primary px-4 py-2 font-semibold text-primary-foreground hover:no-underline">{{ __('Buy') }}</a>
                <a href="{{ route('exchange.sell') }}" class="rounded-[3px] px-4 py-2 font-semibold text-foreground hover:no-underline">{{ __('Sell') }}</a>
            </div>
            @auth <x-ui.button variant="default" :href="route('dashboard.orders')"><x-ui.icon name="clipboard-list" /> {{ __('My trades') }}</x-ui.button> @endauth
        </x-slot:actions>
    </x-apx.page-header>

    <livewire:exchange.offers />
</x-layouts::app>
