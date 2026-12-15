@php
    $me = auth()->user();
    $columns = array_filter(['type' => 'Type', 'status' => 'Status', 'seller' => $own ? null : 'Seller', 'price' => 'Price', 'district' => 'District', 'enquiries' => 'Enquiries', 'updated' => 'Updated']);
    $active = count($types) + count($minerals) + count($districts);
    $label = fn ($list, $chosen) => collect($facets[$list])->whereIn(0, $chosen)->pluck(1)->implode(', ');
@endphp

<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.data-table id="listings" :rows="$rows" :columns="$columns" :hidden="['district']" search="Search listings or L-number"
                     :filters="3" :active="$active" :selected="count($selected)" :export="$canExport">
        <x-slot:views>
            <x-ui.dt-views model="status" :current="$status" :items="$tabs" :counts="$counts" label="Listing views">
                @if ($trashed)
                    <x-slot:after>
                        <a href="{{ route('dashboard.trash', ['type' => 'listings']) }}" class="inline-flex h-11 flex-none items-center gap-1.5 px-3 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground hover:no-underline" title="Deleted listings">
                            <x-ui.icon name="trash-2" class="size-4" /> Trash <span class="font-mono text-xs font-normal">{{ $trashed }}</span>
                        </a>
                    </x-slot:after>
                @endif
            </x-ui.dt-views>
        </x-slot:views>

        <x-slot:actions>
            @if ($canCreate) <x-ui.button size="sm" class="h-[38px]" href="{{ route('dashboard.listings.create') }}"><x-ui.icon name="plus" /> New listing</x-ui.button> @endif
        </x-slot:actions>

        <x-slot:panel>
            @foreach (['types' => 'Type', 'minerals' => 'Mineral', 'districts' => 'District'] as $key => $title)
                <x-ui.dt-facet :label="$title" :active="count($this->{$key})">
                    @forelse ($facets[$key] as [$value, $name, $n])
                        <x-ui.dt-option wire:model.live="{{ $key }}" value="{{ $value }}" :count="$n" wire:key="f-{{ $key }}-{{ $value }}">{{ $name }}</x-ui.dt-option>
                    @empty
                        <p class="text-sm text-muted-foreground">None in these listings.</p>
                    @endforelse
                </x-ui.dt-facet>
            @endforeach
        </x-slot:panel>

        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip label="Search" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($types) <x-ui.dt-chip label="Type" wire:click="$set('types', [])">{{ $label('types', $types) }}</x-ui.dt-chip> @endif
            @if ($minerals) <x-ui.dt-chip label="Mineral" wire:click="$set('minerals', [])">{{ $label('minerals', $minerals) }}</x-ui.dt-chip> @endif
            @if ($districts) <x-ui.dt-chip label="District" wire:click="$set('districts', [])">{{ $label('districts', $districts) }}</x-ui.dt-chip> @endif
        </x-slot:chips>

        <x-slot:bulk>
            @if ($canExport) <x-ui.button size="sm" variant="default" class="h-8" wire:click="export"><x-ui.icon name="download" /> Export</x-ui.button> @endif
            @if ($canDelete)
                <x-ui.button size="sm" variant="ghost-danger" class="h-8 border-destructive" wire:click="trashSelected"
                             wire:confirm="Move the selected listings to the trash? They stop being public and can be restored for 30 days.">
                    <x-ui.icon name="trash-2" /> Move to trash
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            @php $filtering = $active || $search !== '' || $status !== 'all'; @endphp
            <x-ui.empty :icon="$filtering ? 'search' : 'package'" :title="$filtering ? 'No listings match' : ($own ? 'No listings yet' : 'No listings here')">
                @if ($filtering) Change the search or clear the filters. @elseif ($own) List ore, tailings, a claim or equipment. Moderators check it before it goes public. @endif
                <x-slot:action>
                    @if ($filtering) <x-ui.button variant="default" wire:click="clearFilters">Clear filters</x-ui.button>
                    @elseif ($canCreate) <x-ui.button href="{{ route('dashboard.listings.create') }}"><x-ui.icon name="plus" /> New listing</x-ui.button> @endif
                </x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table caption="Listings" min="820px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="title" :sort="$sort" :dir="$dir">Listing</x-ui.th>
                    <x-ui.th data-col="type">Type</x-ui.th>
                    <x-ui.th data-col="status" column="status" :sort="$sort" :dir="$dir">Status</x-ui.th>
                    @unless ($own) <x-ui.th data-col="seller">Seller</x-ui.th> @endunless
                    <x-ui.th data-col="price" column="price_minor" :sort="$sort" :dir="$dir" align="right">Price</x-ui.th>
                    <x-ui.th data-col="district">District</x-ui.th>
                    <x-ui.th data-col="enquiries" align="right">Enquiries</x-ui.th>
                    <x-ui.th data-col="updated" column="updated_at" :sort="$sort" :dir="$dir">Updated</x-ui.th>
                    <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $l)
                    @php
                        $cover = $l->getFirstMedia('images');
                        $href = $me->mayOn('listings.update', $l, 'owner_id') ? route('dashboard.listings.edit', $l)
                            : ($l->isPublic() ? route('marketplace.show', $l->slug) : route('dashboard.moderation', ['l' => $l->id]));
                    @endphp
                    <tr wire:key="l-{{ $l->id }}" aria-selected="{{ in_array($l->id, $selected) ? 'true' : 'false' }}">
                        <x-ui.dt-select :id="$l->id" :label="'Select '.$l->title" />
                        <td class="py-2 pr-3 pl-1">
                            <span class="flex items-center gap-2.5">
                                <span class="block size-[34px] flex-none overflow-hidden rounded-sm bg-card-head">
                                    @if ($cover) <img src="{{ $cover->getUrl('card') }}" alt="" class="size-full object-cover" loading="lazy"> @endif
                                </span>
                                <span class="min-w-0">
                                    <a href="{{ $href }}" class="block max-w-[34ch] truncate font-semibold text-foreground hover:text-link">{{ $l->title }}</a>
                                    <small class="block text-[13px] text-muted-foreground">L-{{ $l->id }} · {{ $l->district?->name ?? 'No district' }}</small>
                                </span>
                            </span>
                        </td>
                        <td class="px-3 py-2" data-col="type"><x-ui.badge :variant="$l->variant()">{{ $l->type?->name }}</x-ui.badge></td>
                        <td class="px-3 py-2" data-col="status"><x-ui.badge :variant="$l->status->badge()">{{ $l->status->label() }}</x-ui.badge></td>
                        @unless ($own) <td class="max-w-48 truncate px-3 py-2" data-col="seller">{{ $l->owner?->name }}</td> @endunless
                        <td class="px-3 py-2 text-right font-mono text-sm whitespace-nowrap" data-col="price">{{ $l->priceLabel() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap" data-col="district">{{ $l->district?->name }}</td>
                        <td class="px-3 py-2 text-right font-mono text-sm" data-col="enquiries">{{ $l->inquiries_count }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="updated">{{ $l->updated_at->diffForHumans(short: true) }}</td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu label="Actions for {{ $l->title }}">
                                @if ($me->mayOn('listings.update', $l, 'owner_id'))
                                    <x-ui.menu-item icon="pencil" :href="route('dashboard.listings.edit', $l)">{{ $l->status->editable() ? 'Edit' : 'Open' }}</x-ui.menu-item>
                                @endif
                                @if ($me->can('listings.moderate') && $l->owner_id !== $me->id)
                                    <x-ui.menu-item icon="shield-check" :href="route('dashboard.moderation', ['l' => $l->id, 'status' => $l->status->value])">Open in moderation</x-ui.menu-item>
                                @endif
                                @if ($l->isPublic()) <x-ui.menu-item icon="external-link" :href="route('marketplace.show', $l->slug)">View public page</x-ui.menu-item> @endif
                                @if ($me->mayOn('listings.delete', $l, 'owner_id'))
                                    <x-ui.menu-item icon="trash-2" danger wire:click="trash({{ $l->id }})" wire:confirm="Move &quot;{{ $l->title }}&quot; to the trash? It stops being public.">Move to trash</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>
</div>
