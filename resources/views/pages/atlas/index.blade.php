<x-layouts::app title="Mineral atlas of Uganda"
    description="Every commodity in Uganda's mineral inventory: where it occurs by district, what resources have been stated, and indicative prices.">
    <x-apx.page-header title="Mineral atlas" eyebrow="Atlas"
        lead="Where each commodity occurs in Uganda, what has been stated about it, and what it trades for. Pick a mineral for its full profile.">
        <x-slot:actions>
            <x-ui.button :href="route('districts.index')" variant="default"><x-ui.icon name="map-pin" /> Browse by district</x-ui.button>
            <x-ui.button :href="route('prices')" variant="default"><x-ui.icon name="trending-up" /> Prices</x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto max-w-[1240px] space-y-4 px-[max(16px,3vw)] pb-12">
        <x-apx.mineral-table :minerals="$minerals" :groups="$groups" :selected="$group" sync />
        <x-apx.sample-notice>
            {{ count($minerals) }} of the 33 commodities in the national inventory are shown while the atlas is built (P2).
            Resource figures come from the planning inventory and get a cited source before launch{{ App\Support\HomeContent::priceStatus()['sample'] ? '; some prices are samples' : '' }}.
        </x-apx.sample-notice>
    </div>
</x-layouts::app>
