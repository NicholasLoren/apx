<div>
    @php
        $ones = ['users' => 'person', 'consultations' => 'consultation', 'listings' => 'listing', 'pages' => 'Help article'];
        $all = $type === 'all';
        $what = $all ? 'items' : strtolower($types[$type]);
    @endphp
    <x-ui.data-table id="trash" :label="__('Trash')" :rows="$rows" :columns="['by' => __('Deleted by'), 'deleted' => __('Deleted'), 'erased' => __('Gone for good')]"
                     :search="__('Search the trash')" :filters="1" :active="$soon ? 1 : 0" :selected="$selected" :sorts="['deleted_at' => __('Deleted')]" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="type" :current="$type" :items="$types" :counts="$counts" :label="__('Kind of record')" />
        </x-slot:views>
        <x-slot:panel>
            <x-ui.dt-facet :label="__('Gone for good')" :active="$soon ? 1 : 0">
                <label class="flex min-h-8 cursor-pointer items-center gap-2.5 text-sm">
                    <input type="checkbox" wire:model.live="soon" class="size-[17px] flex-none accent-primary"> {{ __('Within 7 days') }}
                </label>
            </x-ui.dt-facet>
        </x-slot:panel>
        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip :label="__('Search')" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($soon) <x-ui.dt-chip :label="__('Gone for good')" wire:click="$set('soon', false)">{{ __('within 7 days') }}</x-ui.dt-chip> @endif
        </x-slot:chips>
        <x-slot:bulk>
            <x-ui.button size="sm" variant="default" class="h-8" wire:click="restoreSelected"><x-ui.icon name="undo-2" /> {{ __('Restore') }}</x-ui.button>
            @if ($canForce)
                <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="forceDeleteSelected"
                             wire:confirm.prompt="Delete the selected items for good? This cannot be undone.{{ in_array($type, ['users', 'all'], true) ? __(' The personal data of any person among them is erased.') : '' }}\n\nType delete to confirm.|delete">
                    <x-ui.icon name="trash-2" /> {{ __('Delete forever') }}
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="trash-2" :title="$search !== '' || $soon ? __('Nothing matches') : __('Nothing in the trash')">{{ __('Deleted :value wait here for :days days, so a mistake can be undone.', ['value' => $all ? __('people, consultations, listings and Help articles') : $what, 'days' => $days]) }}</x-ui.empty>
        @else
            <x-ui.table :caption="__('Deleted ').$what" min="760px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('key')" :selected="$selected" />
                    <x-ui.th>{{ __('Item') }}</x-ui.th>
                    <x-ui.th data-col="by">{{ __('Deleted by') }}</x-ui.th>
                    <x-ui.th data-col="deleted" column="deleted_at" :sort="$sort" :dir="$dir">{{ __('Deleted') }}</x-ui.th>
                    <x-ui.th data-col="erased" filter>{{ __('Gone for good') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as ['key' => $key, 'kind' => $kind, 'record' => $row, 'title' => $title])
                    @php
                        $purge = $row->deleted_at->copy()->addDays($days);
                        $left = max(0, (int) ceil(now()->diffInDays($purge, false)));
                    @endphp
                    <x-ui.dt-row wire:key="t-{{ $kind }}-{{ $row->id }}" :id="$key" :title="$title" :selected="$selected">
                        <x-ui.dt-select :id="$key" :label="__('Select ').$title" />
                        <td class="py-2 pr-3 pl-1">
                            <button type="button" wire:click="$set('viewing', {{ $key }})" class="block max-w-full cursor-pointer text-left" tabindex="-1">
                                <span class="block max-w-[44ch] truncate font-semibold hover:text-link">{{ $title }}</span>
                                <small class="block text-[13px] text-muted-foreground">{{ ucfirst($ones[$kind]) }}@if ($row->email) · {{ $row->email }}@endif</small>
                            </button>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap" data-col="by">{{ $by[$key] ?? '—' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="deleted">{{ $row->deleted_at->diffForHumans() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap" data-col="erased">
                            <span @class(['font-semibold text-destructive' => $left <= 5, 'text-muted-foreground' => $left > 5]) title="{{ $purge->apxDate() }}">
                                {{ $left === 0 ? __('Today') : trans_choice('in :count day|in :count days', $left) }}
                            </span>
                        </td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu :label="__('Actions for :title', ['title' => $title])">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $key }})">{{ __('Quick view') }}</x-ui.menu-item>
                                <x-ui.menu-item icon="undo-2" wire:click="restore('{{ $kind }}', {{ $row->id }})">{{ __('Restore') }}</x-ui.menu-item>
                                <x-ui.menu-item icon="copy" :copy="$row->title ?? $row->name">{{ __('Copy name') }}</x-ui.menu-item>
                                @if ($mayForce($kind))
                                    <hr class="my-1.5 border-border-soft">
                                    <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="forceDelete('{{ $kind }}', {{ $row->id }})"
                                                    wire:confirm.prompt="Delete {{ $title }} for good? {{ $kind === 'users' ? __('Their personal data is erased. ') : '' }}This cannot be undone.\n\nType delete to confirm.|delete">{{ __('Delete forever') }}</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>

    <x-ui.drawer model="viewing" :title="$viewed ? $viewed['title'] : __('Item')" :sub="$viewed ? ucfirst($ones[$viewed['kind']]).__(' in the trash') : null" :ids="$rows->pluck('key')">
        @if ($viewed)
            @php
                ['record' => $v, 'kind' => $vk, 'key' => $vkey] = $viewed;
                $purge = $v->deleted_at->copy()->addDays($days);
            @endphp
            <dl class="grid grid-cols-[130px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                @if ($v->email) <dt class="text-muted-foreground">{{ __('Email') }}</dt><dd>{{ $v->email }}</dd> @endif
                @if ($vk === 'listings') <dt class="text-muted-foreground">{{ __('Listing') }}</dt><dd class="font-mono">L-{{ $v->id }}</dd> @endif
                <dt class="text-muted-foreground">{{ __('Deleted by') }}</dt><dd>{{ $by[$vkey] ?? '—' }}</dd>
                <dt class="text-muted-foreground">{{ __('Deleted') }}</dt><dd>{{ $v->deleted_at->apxDateTime() }}</dd>
                <dt class="text-muted-foreground">{{ __('Gone for good') }}</dt><dd>{{ $purge->apxDate() }}</dd>
            </dl>
            <p class="mt-5 text-sm text-muted-foreground">{{ __('Restoring puts it back exactly as it was:value. After :apx_date it is erased and cannot come back.', ['value' => $vk === 'listings' ? __(', in the same state') : '', 'apx_date' => $purge->apxDate()]) }}</p>
            <x-slot:footer>
                <x-ui.button size="sm" wire:click="restore('{{ $vk }}', {{ $v->id }})"><x-ui.icon name="undo-2" /> {{ __('Restore') }}</x-ui.button>
            </x-slot:footer>
        @endif
    </x-ui.drawer>
</div>
