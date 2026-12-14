<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.card flush>
        <div x-data="{ type: $wire.entangle('type').live }">
            <x-ui.tabs model="type" :selected="$type" :items="$types" :counts="$counts" label="Kind of record" controls="trash-rows" class="border-b border-border px-[7px]" />
        </div>
        <div id="trash-rows" role="tabpanel">
            @if ($rows->isEmpty())
                <x-ui.empty icon="trash-2" title="The trash is empty">Deleted {{ strtolower($types[$type]) }} wait here for {{ $days }} days, so a mistake can be undone.</x-ui.empty>
            @else
                <x-ui.table :caption="'Deleted '.strtolower($types[$type])" min="640px">
                    <x-slot:head>
                        <x-ui.th>Record</x-ui.th>
                        <x-ui.th>Deleted</x-ui.th>
                        <x-ui.th>Erased on</x-ui.th>
                        <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                    </x-slot:head>
                    @foreach ($rows as $row)
                        @php $purge = $row->deleted_at->copy()->addDays($days); @endphp
                        <tr wire:key="t-{{ $type }}-{{ $row->id }}">
                            <td class="py-2.5 pr-3 pl-[15px]">
                                <span class="block font-semibold">{{ $this->title($row) }}</span>
                                <span class="block text-sm text-muted-foreground">{{ $row->email }}</span>
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap text-muted-foreground">{{ $row->deleted_at->diffForHumans() }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap {{ $purge->diffInDays() < 5 ? 'font-semibold text-destructive' : 'text-muted-foreground' }}">{{ $purge->format('j M Y') }}</td>
                            <td class="py-2.5 pr-[15px] pl-3 text-right whitespace-nowrap">
                                <x-ui.button size="sm" variant="default" wire:click="restore('{{ $type }}', {{ $row->id }})"><x-ui.icon name="undo-2" /> Restore</x-ui.button>
                                @if ($canForce)
                                    <x-ui.button size="sm" variant="ghost-danger" wire:click="forceDelete('{{ $type }}', {{ $row->id }})"
                                                 wire:confirm="Delete {{ $this->title($row) }} for good? {{ $type === 'users' ? 'Their personal data is erased.' : '' }} This cannot be undone.">Delete forever</x-ui.button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
        @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
    </x-ui.card>
</div>
