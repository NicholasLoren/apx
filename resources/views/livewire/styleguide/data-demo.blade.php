<div>
    <x-ui.card flush>
        <div class="flex flex-wrap items-center gap-3 px-[15px] py-3">
            <x-ui.search id="sg-data-search" label="Search material or district" wire:model.live.debounce.200ms="search" />
            <span class="flex-1"></span>
            <x-ui.button variant="default"><x-ui.icon name="download" /> Export</x-ui.button>
        </div>
        @if ($rows->isEmpty())
            <x-ui.empty icon="package" title="Nothing matches">Try another word, or clear the search.
                <x-slot:action><x-ui.button size="sm" variant="default" wire:click="$set('search', '')">Clear search</x-ui.button></x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table caption="Sample listings" min="560px" class="border-t border-border">
                <x-slot:head>
                    <x-ui.th column="name" :sort="$sort" :dir="$dir">Material</x-ui.th>
                    <x-ui.th column="district" :sort="$sort" :dir="$dir">District</x-ui.th>
                    <x-ui.th column="tonnes" :sort="$sort" :dir="$dir" align="right">Tonnes</x-ui.th>
                    <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $id => $r)
                    <tr wire:key="sg-{{ $id }}">
                        <td class="py-2.5 pr-3 pl-[15px]"><button type="button" wire:click="$set('viewing', {{ $id }})" class="cursor-pointer font-semibold text-link hover:underline">{{ $r['name'] }}</button></td>
                        <td class="px-3 py-2.5">{{ $r['district'] }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format($r['tonnes']) }}</td>
                        <td class="py-2.5 pr-[15px] pl-3 text-right">
                            <x-ui.menu label="Actions for {{ $r['name'] }}">
                                <x-ui.menu-item icon="eye" wire:click="$set('viewing', {{ $id }})">Quick view</x-ui.menu-item>
                                <x-ui.menu-item icon="pencil">Edit</x-ui.menu-item>
                                <x-ui.menu-item icon="trash-2" danger wire:click="$set('confirming', {{ $id }})">Move to trash</x-ui.menu-item>
                            </x-ui.menu>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
        <div class="flex items-center gap-3 border-t border-border bg-card-head px-[15px] py-2.5 text-sm text-muted-foreground">
            {{ $rows->count() }} of 4 · <code class="font-mono">x-ui.pager</code> adds page size and previous/next for paginated lists
        </div>
    </x-ui.card>

    <x-ui.drawer model="viewing" :title="$viewed['name'] ?? 'Listing'">
        @if ($viewed)
            <dl class="grid grid-cols-[110px_1fr] gap-y-2 text-[15px]">
                <dt class="text-muted-foreground">District</dt><dd>{{ $viewed['district'] }}</dd>
                <dt class="text-muted-foreground">Tonnes</dt><dd>{{ number_format($viewed['tonnes']) }}</dd>
            </dl>
        @endif
        <x-slot:footer><x-ui.button size="sm" wire:click="$set('viewing', null)">Done</x-ui.button></x-slot:footer>
    </x-ui.drawer>

    <x-ui.modal model="confirming" title="Move to the trash?">
        <p class="text-[15px]">It can be restored from Trash for 30 days.</p>
        <x-slot:footer>
            <x-ui.button variant="default" wire:click="$set('confirming', null)">Cancel</x-ui.button>
            <x-ui.button variant="destructive" wire:click="$set('confirming', null)">Move to trash</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
