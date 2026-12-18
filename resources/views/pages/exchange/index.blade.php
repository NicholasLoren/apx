<x-layouts::app title="P2P exchange: buy ore, tailings and equipment"
    description="Order Ugandan ore, concentrate, tailings and mining equipment from checked sellers. Agree price, quantity and handover in the order chat.">
    <x-apx.page-header title="P2P exchange" eyebrow="Buy"
        lead="Compare offers from checked sellers, order within their terms, and agree the final price, quantity and handover with them in the order chat.">
        <x-slot:actions>
            <div class="inline-flex rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="Buy or sell">
                <a href="{{ route('exchange.index') }}" aria-current="page" class="rounded-[3px] bg-primary px-4 py-2 font-semibold text-primary-foreground hover:no-underline">Buy</a>
                <a href="{{ route('exchange.sell') }}" class="rounded-[3px] px-4 py-2 font-semibold text-foreground hover:no-underline">Sell</a>
            </div>
            @auth <x-ui.button variant="default" :href="route('dashboard.orders')"><x-ui.icon name="clipboard-list" /> My trades</x-ui.button> @endauth
        </x-slot:actions>
    </x-apx.page-header>

    <livewire:exchange.offers />
</x-layouts::app>
