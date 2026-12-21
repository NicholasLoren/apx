@php
    $me = auth()->user();
    $columns = array_filter(['type' => 'Type', 'status' => 'Status', 'seller' => $own ? null : __('Seller'), 'price' => 'Price', 'district' => 'District', 'enquiries' => 'Enquiries', 'updated' => 'Updated']);
    $active = count($types) + count($minerals) + count($districts);
    $label = fn ($list, $chosen) => collect($facets[$list])->whereIn(0, $chosen)->pluck(1)->implode(', ');
@endphp

<div>
    <x-ui.data-table id="listings" :label="__('Listings')" :rows="$rows" :columns="$columns" :hidden="['district']" :search="__('Search listings or L-number')"
                     :filters="3" :active="$active" :selected="$selected" :export="$this->exportDialog()"
                     :sorts="['title' => __('Title'), 'price_minor' => __('Price'), 'updated_at' => __('Updated')]" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="status" :current="$status" :items="$tabs" :counts="$counts" :label="__('Listing views')">
                @if ($trashed)
                    <x-slot:after>
                        <a href="{{ route('dashboard.trash', ['type' => 'listings']) }}" class="inline-flex h-11 flex-none items-center gap-1.5 px-3 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground hover:no-underline" title="{{ __('Deleted listings') }}">
                            <x-ui.icon name="trash-2" class="size-4" /> {{ __('Trash') }} <span class="font-mono text-xs font-normal">{{ $trashed }}</span>
                        </a>
                    </x-slot:after>
                @endif
            </x-ui.dt-views>
        </x-slot:views>

        <x-slot:menu>
            @if ($canCreate) <x-ui.menu-item icon="plus" :href="route('dashboard.listings.create')">{{ __('New listing') }}</x-ui.menu-item> @endif
            @if ($trashed) <x-ui.menu-item icon="trash-2" :href="route('dashboard.trash', ['type' => 'listings'])">{{ __('Open trash') }}</x-ui.menu-item> @endif
        </x-slot:menu>

        <x-slot:actions>
            @if ($canCreate) <x-ui.button size="sm" class="h-[38px]" href="{{ route('dashboard.listings.create') }}" :aria-label="__('New listing')"><x-ui.icon name="plus" /> <span class="max-sm:hidden">{{ __('New listing') }}</span></x-ui.button> @endif
        </x-slot:actions>

        <x-slot:panel>
            @foreach (['types' => 'Type', 'minerals' => 'Mineral', 'districts' => 'District'] as $key => $title)
                <x-ui.dt-facet :label="$title" :active="count($this->{$key})">
                    @forelse ($facets[$key] as [$value, $name, $n])
                        <x-ui.dt-option wire:model.live="{{ $key }}" value="{{ $value }}" :count="$n" wire:key="f-{{ $key }}-{{ $value }}">{{ $name }}</x-ui.dt-option>
                    @empty
                        <p class="text-sm text-muted-foreground">{{ __('None in these listings.') }}</p>
                    @endforelse
                </x-ui.dt-facet>
            @endforeach
        </x-slot:panel>

        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip :label="__('Search')" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($types) <x-ui.dt-chip :label="__('Type')" wire:click="$set('types', [])">{{ $label('types', $types) }}</x-ui.dt-chip> @endif
            @if ($minerals) <x-ui.dt-chip :label="__('Mineral')" wire:click="$set('minerals', [])">{{ $label('minerals', $minerals) }}</x-ui.dt-chip> @endif
            @if ($districts) <x-ui.dt-chip :label="__('District')" wire:click="$set('districts', [])">{{ $label('districts', $districts) }}</x-ui.dt-chip> @endif
        </x-slot:chips>

        <x-slot:bulk>
            @if ($canModerate) <x-ui.button size="sm" variant="default" class="h-8" wire:click="approveSelected" wire:confirm="Approve the selected listings that are waiting for review? They go live straight away."><x-ui.icon name="check" /> {{ __('Approve') }}</x-ui.button> @endif
            @if ($canExport) <x-ui.button size="sm" variant="default" class="h-8" x-on:click="$wire.openExport(hidden)"><x-ui.icon name="download" /> {{ __('Export') }}</x-ui.button> @endif
            @if ($canDelete)
                <x-ui.button size="sm" variant="ghost-danger" class="h-8 border-destructive" wire:click="trashSelected"
                             wire:confirm="Move the selected listings to the trash? They stop being public and can be restored for {{ setting('retention.trash_days') }} days.">
                    <x-ui.icon name="trash-2" /> {{ __('Move to trash') }}
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            @php $filtering = $active || $search !== '' || $status !== 'all'; @endphp
            <x-ui.empty :icon="$filtering ? 'search' : 'package'" :title="$filtering ? __('No listings match') : ($own ? __('No listings yet') : __('No listings here'))">
                @if ($filtering) {{ __('Change the search or clear the filters.') }} @elseif ($own) {{ __('List ore, tailings, a claim or equipment. Moderators check it before it goes public.') }} @endif
                <x-slot:action>
                    @if ($filtering) <x-ui.button variant="default" wire:click="clearFilters">{{ __('Clear filters') }}</x-ui.button>
                    @elseif ($canCreate) <x-ui.button href="{{ route('dashboard.listings.create') }}"><x-ui.icon name="plus" /> {{ __('New listing') }}</x-ui.button> @endif
                </x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table :caption="__('Listings')" min="820px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="title" :sort="$sort" :dir="$dir">{{ __('Listing') }}</x-ui.th>
                    <x-ui.th data-col="type" filter>{{ __('Type') }}</x-ui.th>
                    <x-ui.th data-col="status" column="status" :sort="$sort" :dir="$dir">{{ __('Status') }}</x-ui.th>
                    @unless ($own) <x-ui.th data-col="seller">{{ __('Seller') }}</x-ui.th> @endunless
                    <x-ui.th data-col="price" column="price_minor" :sort="$sort" :dir="$dir" align="right">{{ __('Price') }}</x-ui.th>
                    <x-ui.th data-col="district" filter>{{ __('District') }}</x-ui.th>
                    <x-ui.th data-col="enquiries" align="right">{{ __('Enquiries') }}</x-ui.th>
                    <x-ui.th data-col="updated" column="updated_at" :sort="$sort" :dir="$dir">{{ __('Updated') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $l)
                    @php
                        $cover = $l->getFirstMedia('images');
                        $href = route('dashboard.listings.show', $l);
                    @endphp
                    <x-ui.dt-row wire:key="l-{{ $l->id }}" :id="$l->id" :title="$l->title" :selected="$selected">
                        <x-ui.dt-select :id="$l->id" :label="__('Select ').$l->title" />
                        <td class="py-2 pr-3 pl-1">
                            <span class="flex items-center gap-2.5">
                                <span class="block size-[34px] flex-none overflow-hidden rounded-sm bg-card-head">
                                    @if ($cover) <img src="{{ $cover->getUrl('card') }}" alt="" class="size-full object-cover" loading="lazy"> @endif
                                </span>
                                <span class="min-w-0">
                                    <a href="{{ $href }}" class="block max-w-[34ch] truncate font-semibold text-foreground hover:text-link" tabindex="-1">{{ $l->title }}</a>
                                    <small class="block text-[13px] text-muted-foreground">L-{{ $l->id }} · {{ $l->district?->name ?? 'No district' }}</small>
                                </span>
                            </span>
                        </td>
                        <td class="px-3 py-2" data-col="type"><x-ui.badge :variant="$l->variant()">{{ $l->type?->name }}</x-ui.badge></td>
                        <td class="px-3 py-2" data-col="status"><x-ui.badge :variant="$l->status->badge()">{{ $l->status->label() }}</x-ui.badge></td>
                        @unless ($own) <td class="max-w-48 truncate px-3 py-2" data-col="seller">{{ $l->owner?->name }}</td> @endunless
                        <td class="px-3 py-2 text-right font-mono text-sm whitespace-nowrap" data-col="price">{{ $l->priceLabel() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap" data-col="district">{{ $l->district?->name }}</td>
                        <td class="px-3 py-2 text-right font-mono text-sm" data-col="enquiries" data-label="Enquiries">{{ $l->inquiries_count }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="updated" data-label="Updated">{{ $l->updated_at->diffForHumans(short: true) }}</td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu :label="__('Actions for :title', ['title' => $l->title])">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $l->id }})">{{ __('Quick view') }}</x-ui.menu-item>
                                <x-ui.menu-item icon="arrow-right" key="O" :href="route('dashboard.listings.show', $l)">{{ __('Open page') }}</x-ui.menu-item>
                                @if ($me->mayOn('listings.update', $l, 'owner_id'))
                                    <x-ui.menu-item icon="pencil" key="E" :href="route('dashboard.listings.edit', $l)">{{ $l->status->editable() ? __('Edit') : __('Change') }}</x-ui.menu-item>
                                @endif
                                @if ($canModerate && $l->owner_id !== $me->id)
                                    <x-ui.menu-item icon="shield-check" :href="route('dashboard.moderation', ['l' => $l->id, 'status' => $l->status->value])">{{ $l->status === App\Enums\ListingStatus::Pending ? __('Review in moderation') : __('Open in moderation') }}</x-ui.menu-item>
                                @endif
                                @if ($l->isPublic()) <x-ui.menu-item icon="external-link" :href="route('marketplace.show', $l->slug)">{{ __('View public page') }}</x-ui.menu-item> @endif
                                <x-ui.menu-item icon="link" :copy="$l->isPublic() ? route('marketplace.show', $l->slug) : route('dashboard.listings.show', $l)">{{ __('Copy link') }}</x-ui.menu-item>
                                @if ($me->mayOn('listings.delete', $l, 'owner_id'))
                                    <hr class="my-1.5 border-border-soft">
                                    <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash({{ $l->id }})" wire:confirm="Move &quot;{{ $l->title }}&quot; to the trash? It stops being public.">{{ __('Move to trash') }}</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>

    <x-ui.drawer model="viewing" :title="$viewed?->title ?? 'Listing'" :sub="$viewed ? 'L-'.$viewed->id.' · '.$viewed->type?->name : null" :ids="$rows->pluck('id')" width="560px">
        @if ($viewed)
            @php $cover = $viewed->getFirstMedia('images'); @endphp
            @if ($cover) <img src="{{ $cover->getUrl('card') }}" alt="" class="mb-4 aspect-[16/9] w-full rounded object-cover"> @endif
            <dl class="grid grid-cols-[130px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                <dt class="text-muted-foreground">{{ __('Status') }}</dt><dd><x-ui.badge :variant="$viewed->status->badge()">{{ $viewed->status->label() }}</x-ui.badge></dd>
                <dt class="text-muted-foreground">{{ __('Price') }}</dt><dd class="font-mono">{{ $viewed->priceLabel() }}</dd>
                @foreach ($viewed->details() as $d) <dt class="text-muted-foreground">{{ $d['label'] }}</dt><dd>{{ $d['value'] }}</dd> @endforeach
                <dt class="text-muted-foreground">{{ __('District') }}</dt><dd>{{ $viewed->district?->name ?? '—' }}</dd>
                <dt class="text-muted-foreground">{{ __('Minerals') }}</dt><dd>{{ $viewed->minerals->pluck('name')->implode(', ') ?: '—' }}</dd>
                @unless ($own) <dt class="text-muted-foreground">{{ __('Seller') }}</dt><dd>{{ $viewed->owner?->name }} <span class="text-muted-foreground">· {{ $viewed->owner?->email }}</span></dd> @endunless
                <dt class="text-muted-foreground">{{ __('Enquiries') }}</dt><dd class="font-mono">{{ $viewed->inquiries_count }}</dd>
                <dt class="text-muted-foreground">{{ __('Updated') }}</dt><dd>{{ $viewed->updated_at->apxDateTime() }}</dd>
            </dl>
            @if ($viewed->rejection_reason && in_array($viewed->status, [App\Enums\ListingStatus::Rejected, App\Enums\ListingStatus::TakenDown], true))
                <x-ui.alert variant="danger" class="mt-4"><b>{{ __('Reason given:') }}</b> {{ $viewed->rejection_reason }}</x-ui.alert>
            @endif
            @if ($canModerate)
                @foreach (App\Livewire\Dashboard\Moderation::flags($viewed) as $flag)
                    <p class="mt-3 flex items-center gap-2 text-[15px] text-claim"><x-ui.icon name="triangle-alert" class="size-4 flex-none" /> {{ $flag }}</p>
                @endforeach
            @endif
            <h3 class="mt-5 text-sm font-semibold text-muted-foreground">{{ __('Description') }}</h3>
            <p class="mt-1 text-[15px] whitespace-pre-line">{{ $viewed->body }}</p>
        @endif
        @if ($viewed)
            <x-slot:more>
                <x-ui.menu-item icon="link" :copy="$viewed->isPublic() ? route('marketplace.show', $viewed->slug) : route('dashboard.listings.show', $viewed)">{{ __('Copy link') }}</x-ui.menu-item>
                @if ($viewed->isPublic()) <x-ui.menu-item icon="external-link" :href="route('marketplace.show', $viewed->slug)">{{ __('View public page') }}</x-ui.menu-item> @endif
                @if ($me->mayOn('listings.delete', $viewed, 'owner_id'))
                    <x-ui.menu-item icon="trash-2" danger wire:click="trash({{ $viewed->id }})" wire:confirm="Move &quot;{{ $viewed->title }}&quot; to the trash? It stops being public.">{{ __('Move to trash') }}</x-ui.menu-item>
                @endif
            </x-slot:more>
            <x-slot:footer>
                <x-ui.button size="sm" href="{{ route('dashboard.listings.show', $viewed) }}" wire:navigate>{{ __('Open page') }} <x-ui.icon name="arrow-right" /></x-ui.button>
                @if ($me->mayOn('listings.update', $viewed, 'owner_id'))
                    <x-ui.button size="sm" variant="default" href="{{ route('dashboard.listings.edit', $viewed) }}"><x-ui.icon name="pencil" /> {{ $viewed->status->editable() ? __('Edit') : __('Change') }}</x-ui.button>
                @endif
                @if ($canModerate && $viewed->owner_id !== $me->id)
                    <x-ui.button size="sm" variant="default" href="{{ route('dashboard.moderation', ['l' => $viewed->id, 'status' => $viewed->status->value]) }}"><x-ui.icon name="shield-check" /> {{ $viewed->status === App\Enums\ListingStatus::Pending ? __('Review') : __('Moderation') }}</x-ui.button>
                @endif
            </x-slot:footer>
        @endif
    </x-ui.drawer>
</div>
