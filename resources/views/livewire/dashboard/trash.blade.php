<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.data-table id="trash" :rows="$rows" :columns="['deleted' => 'Deleted', 'erased' => 'Erased on']" search="Search the trash" :selected="count($selected)">
        <x-slot:views>
            <x-ui.dt-views model="type" :current="$type" :items="$types" :counts="$counts" label="Kind of record" />
        </x-slot:views>
        <x-slot:bulk>
            <x-ui.button size="sm" variant="default" class="h-8" wire:click="restoreSelected"><x-ui.icon name="undo-2" /> Restore</x-ui.button>
            @if ($canForce)
                <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="forceDeleteSelected" wire:confirm="Delete the selected items for good? This cannot be undone.">
                    <x-ui.icon name="trash-2" /> Delete forever
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="trash-2" :title="$search !== '' ? 'Nothing matches' : 'Nothing in the trash'">Deleted {{ strtolower($types[$type]) }} wait here for {{ $days }} days, so a mistake can be undone.</x-ui.empty>
        @else
            <x-ui.table :caption="'Deleted '.strtolower($types[$type])" min="640px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th>Record</x-ui.th>
                    <x-ui.th data-col="deleted" column="deleted_at" :sort="$sort" :dir="$dir">Deleted</x-ui.th>
                    <x-ui.th data-col="erased">Erased on</x-ui.th>
                    <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $row)
                    @php $purge = $row->deleted_at->copy()->addDays($days); @endphp
                    <tr wire:key="t-{{ $type }}-{{ $row->id }}" aria-selected="{{ in_array($row->id, $selected) ? 'true' : 'false' }}">
                        <x-ui.dt-select :id="$row->id" :label="'Select '.$this->title($row)" />
                        <td class="py-2 pr-3 pl-1">
                            <span class="block font-semibold">{{ $this->title($row) }}</span>
                            <small class="block text-[13px] text-muted-foreground">{{ $row->email }}</small>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="deleted">{{ $row->deleted_at->diffForHumans() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap {{ $purge->diffInDays() < 5 ? 'font-semibold text-destructive' : 'text-muted-foreground' }}" data-col="erased">{{ $purge->format('j M Y') }}</td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu label="Actions for {{ $this->title($row) }}">
                                <x-ui.menu-item icon="undo-2" wire:click="restore('{{ $type }}', {{ $row->id }})">Restore</x-ui.menu-item>
                                @if ($canForce)
                                    <x-ui.menu-item icon="trash-2" danger wire:click="forceDelete('{{ $type }}', {{ $row->id }})"
                                                    wire:confirm="Delete {{ $this->title($row) }} for good? {{ $type === 'users' ? 'Their personal data is erased.' : '' }} This cannot be undone.">Delete forever</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>
</div>
