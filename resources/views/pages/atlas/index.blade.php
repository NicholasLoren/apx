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
        {{-- FR-20: district filter. A plain GET form, so it works before scripts load. --}}
        <form method="get" action="{{ route('atlas.index') }}" class="flex flex-wrap items-end gap-3" x-data>
            @if ($group !== 'all') <input type="hidden" name="group" value="{{ $group }}"> @endif
            <x-ui.field label="District" for="atlas-district" class="w-full max-w-xs">
                <x-ui.select id="atlas-district" name="district" @change="$el.form.requestSubmit()">
                    <option value="">All districts</option>
                    @foreach ($districts as $slug => $name)
                        <option value="{{ $slug }}" @selected($slug === $district)>{{ $name }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <noscript><x-ui.button type="submit" variant="default">Show</x-ui.button></noscript>
            @if ($district)
                <p class="flex min-h-11 items-center gap-3 text-sm text-muted-foreground" role="status">
                    {{ count($minerals) }} of {{ $total }} minerals recorded in {{ $districts[$district] }}.
                    <a href="{{ route('districts.show', $district) }}">{{ $districts[$district] }} district page</a>
                    <a href="{{ route('atlas.index', array_filter(['group' => $group !== 'all' ? $group : null])) }}">Clear</a>
                </p>
            @endif
        </form>

        <x-apx.mineral-table :minerals="$minerals" :groups="$groups" :selected="$group" sync />
        @if ($points)
            <section aria-labelledby="atlas-map-h" class="pt-4">
                <h2 id="atlas-map-h" class="mb-3 text-2xl font-extrabold">Map of districts</h2>
                <x-apx.district-map :points="$points" />
            </section>
        @endif

        <x-apx.sample-notice>
            {{ $total }} of the 33 commodities in the national inventory are shown while the atlas is built (P2).
            Resource figures come from the planning inventory and get a cited source before launch{{ App\Support\HomeContent::priceStatus()['sample'] ? '; some prices are samples' : '' }}.
        </x-apx.sample-notice>
    </div>
</x-layouts::app>
