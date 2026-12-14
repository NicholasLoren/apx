<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif
    <x-ui.card flush>
        <div x-data="{ status: $wire.entangle('status').live }">
            <x-ui.tabs model="status" :selected="$status" :items="$tabs" :counts="$counts" label="Listing status" controls="listing-rows" class="border-b border-border px-[7px]" />
        </div>
        <div class="flex flex-wrap items-center gap-3 px-[15px] py-3">
            <x-ui.search id="l-search" label="Search titles" wire:model.live.debounce.300ms="search" />
            <span class="flex-1"></span>
            @if ($canExport) <x-ui.button variant="default" wire:click="export"><x-ui.icon name="download" /> Export</x-ui.button> @endif
            @if ($canCreate) <x-ui.button href="{{ route('dashboard.listings.create') }}"><x-ui.icon name="plus" /> New listing</x-ui.button> @endif
        </div>
        <div id="listing-rows" role="tabpanel">
            @if ($rows->isEmpty())
                <x-ui.empty icon="package" :title="$own ? 'No listings yet' : 'No listings here'">
                    @if ($own) List ore, tailings, a claim or equipment. Moderators check it before it goes public. @endif
                    @if ($canCreate) <x-slot:action><x-ui.button href="{{ route('dashboard.listings.create') }}"><x-ui.icon name="plus" /> New listing</x-ui.button></x-slot:action> @endif
                </x-ui.empty>
            @else
                <x-ui.table caption="Listings" min="760px" class="border-t border-border">
                    <x-slot:head>
                        <x-ui.th column="title" :sort="$sort" :dir="$dir">Listing</x-ui.th>
                        @unless ($own) <x-ui.th>Seller</x-ui.th> @endunless
                        <x-ui.th>Price</x-ui.th>
                        <x-ui.th column="status" :sort="$sort" :dir="$dir">Status</x-ui.th>
                        <x-ui.th column="updated_at" :sort="$sort" :dir="$dir">Updated</x-ui.th>
                        <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                    </x-slot:head>
                    @foreach ($rows as $l)
                        @php $cover = $l->getFirstMedia('images'); @endphp
                        <tr wire:key="l-{{ $l->id }}">
                            <td class="py-2 pr-3 pl-[15px]">
                                <a href="{{ $own ? route('dashboard.listings.edit', $l) : ($l->isPublic() ? route('marketplace.show', $l->slug) : route('dashboard.moderation', ['l' => $l->id])) }}" class="flex items-center gap-3 text-foreground hover:no-underline">
                                    <span class="block h-12 w-16 flex-none overflow-hidden rounded-sm bg-card-head">
                                        @if ($cover) <img src="{{ $cover->getUrl('card') }}" alt="" class="size-full object-cover" loading="lazy"> @endif
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-link hover:underline">{{ $l->title }}</span>
                                        <span class="block text-sm text-muted-foreground">{{ $l->type?->name }} · {{ $l->district?->name ?? 'No district' }}</span>
                                    </span>
                                </a>
                            </td>
                            @unless ($own) <td class="px-3 py-2 text-muted-foreground">{{ $l->owner?->name }}</td> @endunless
                            <td class="px-3 py-2 font-mono text-sm whitespace-nowrap">{{ $l->priceLabel() }}</td>
                            <td class="px-3 py-2"><x-ui.badge :variant="$l->status->badge()">{{ $l->status->label() }}</x-ui.badge></td>
                            <td class="px-3 py-2 whitespace-nowrap text-muted-foreground">{{ $l->updated_at->diffForHumans(short: true) }}</td>
                            <td class="py-2 pr-[15px] pl-3 text-right">
                                <x-ui.menu label="Actions for {{ $l->title }}">
                                    @if (auth()->user()->mayOn('listings.update', $l, 'owner_id'))
                                        <x-ui.menu-item icon="pencil" :href="route('dashboard.listings.edit', $l)">{{ $l->status->editable() ? 'Edit' : 'Open' }}</x-ui.menu-item>
                                    @endif
                                    @if ($l->isPublic()) <x-ui.menu-item icon="external-link" :href="route('marketplace.show', $l->slug)">View public page</x-ui.menu-item> @endif
                                    @if (auth()->user()->mayOn('listings.delete', $l, 'owner_id'))
                                        <x-ui.menu-item icon="trash-2" danger wire:click="trash({{ $l->id }})" wire:confirm="Move &quot;{{ $l->title }}&quot; to the trash? It stops being public.">Move to trash</x-ui.menu-item>
                                    @endif
                                </x-ui.menu>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
        <x-ui.pager :rows="$rows" />
    </x-ui.card>
</div>
