@php
    $counts = ['all' => count($listings)] + collect($listings)->countBy('type')->all() + array_fill_keys(array_keys($types), 0);
@endphp

<x-layouts::app title="Marketplace: ore, tailings, claims and equipment"
    description="Buy, sell, lease or partner on Ugandan ore, concentrate, tailings, mining claims and equipment. Every listing is checked by a moderator.">
    <x-apx.page-header title="Marketplace" eyebrow="Buy, sell, lease or partner"
        lead="Ore, tailings, mines, claims and equipment. Every listing is checked by our moderators before it goes live, and sellers of ore and claims pass KYC.">
        <x-slot:actions>
            <x-ui.button :href="route('register')" ping>List for free</x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto max-w-[1240px] space-y-4 px-[max(16px,3vw)] pb-12"
         x-data="{ type: @js($type) }"
         x-effect="const u = new URL(location); type === 'all' ? u.searchParams.delete('type') : u.searchParams.set('type', type); history.replaceState(history.state, '', u)">
        <x-ui.tabs model="type" :selected="$type" :items="$types" :counts="$counts" label="Listing types" controls="listings" class="border-b border-border" />

        <div id="listings" role="tabpanel" :aria-labelledby="'listings-tab-' + type" aria-labelledby="listings-tab-{{ $type }}">
            <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4">
                @foreach ($listings as $listing)
                    <x-apx.listing-card :listing="$listing" level="h2" x-show="type === 'all' || type === '{{ $listing['type'] }}'"
                        :style="$type === 'all' || $type === $listing['type'] ? null : 'display: none'" />
                @endforeach
            </div>
            @foreach ($types as $key => $label)
                @if (($counts[$key] ?? 0) === 0)
                    <div x-cloak x-show="type === '{{ $key }}'" class="rounded border border-dashed border-border bg-card p-8 text-center">
                        <p class="font-semibold">No {{ strtolower($label) }} listed yet.</p>
                        <p class="mt-1 text-sm text-muted-foreground">Have some to sell or lease? <a href="{{ route('register') }}">List it for free</a>, or <a href="{{ route('book', ['service' => 'expert-sourcing']) }}">tell us what you are looking for</a>.</p>
                    </div>
                @endif
            @endforeach
        </div>

        <x-apx.sample-notice>Sample listings until the marketplace opens (P3). Search, filters by mineral and district, and enquiries arrive with it.</x-apx.sample-notice>
    </div>
</x-layouts::app>
