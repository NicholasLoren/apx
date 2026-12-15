<div>
    <x-ui.data-table id="styleguide" label="Sample listings" :rows="$rows" :columns="['district' => 'District', 'tonnes' => 'Tonnes']" search="Search material or district"
                     :filters="1" :active="count($districts)" :selected="$selected" :export="$this->exportDialog()" :sorts="['name' => 'Material', 'tonnes' => 'Tonnes']" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="view" :current="$view" :items="['all' => 'All', 'live' => 'Live', 'draft' => 'Draft']" :counts="$counts" label="Sample views" />
        </x-slot:views>
        <x-slot:panel>
            <x-ui.dt-facet label="District" :active="count($districts)">
                @foreach ($facet as $name => $n)
                    <x-ui.dt-option wire:model.live="districts" value="{{ $name }}" :count="$n" wire:key="sg-f-{{ $name }}">{{ $name }}</x-ui.dt-option>
                @endforeach
            </x-ui.dt-facet>
        </x-slot:panel>
        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip label="Search" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($districts) <x-ui.dt-chip label="District" wire:click="$set('districts', [])">{{ implode(', ', $districts) }}</x-ui.dt-chip> @endif
        </x-slot:chips>
        <x-slot:bulk>
            <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="clearSelection"><x-ui.icon name="trash-2" /> Move to trash</x-ui.button>
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="search" title="Nothing matches">Try another word, or clear the filters.
                <x-slot:action><x-ui.button size="sm" variant="default" wire:click="clearFilters">Clear filters</x-ui.button></x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table caption="Sample listings" min="560px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="name" :sort="$sort" :dir="$dir">Material</x-ui.th>
                    <x-ui.th data-col="district" column="district" :sort="$sort" :dir="$dir" filter>District</x-ui.th>
                    <x-ui.th data-col="tonnes" column="tonnes" :sort="$sort" :dir="$dir" align="right">Tonnes</x-ui.th>
                    <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $r)
                    <x-ui.dt-row wire:key="sg-{{ $r['id'] }}" :id="$r['id']" :title="$r['name']" :selected="$selected">
                        <x-ui.dt-select :id="$r['id']" :label="'Select '.$r['name']" />
                        <td class="py-2 pr-3 pl-1">
                            <button type="button" wire:click="$set('viewing', {{ $r['id'] }})" class="cursor-pointer text-left font-semibold hover:text-link" tabindex="-1">{{ $r['name'] }}</button>
                            <small class="block text-[13px] text-muted-foreground">L-{{ 2100 + $r['id'] }} · {{ $r['live'] ? 'Live' : 'Draft' }}</small>
                        </td>
                        <td class="px-3 py-2" data-col="district">{{ $r['district'] }}</td>
                        <td class="px-3 py-2 text-right font-mono text-sm" data-col="tonnes">{{ \App\Support\Format::number($r['tonnes']) }}</td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu label="Actions for {{ $r['name'] }}">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $r['id'] }})">Quick view</x-ui.menu-item>
                                <x-ui.menu-item icon="pencil" key="E">Edit</x-ui.menu-item>
                                <x-ui.menu-item icon="link" copy="L-{{ 2100 + $r['id'] }}">Copy reference</x-ui.menu-item>
                                <hr class="my-1.5 border-border-soft">
                                <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="$set('confirming', {{ $r['id'] }})">Move to trash</x-ui.menu-item>
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>
    <p class="mt-2 text-sm text-muted-foreground"><code class="font-mono">x-ui.data-table</code> with <code class="font-mono">x-ui.dt-views</code>, <code class="font-mono">dt-facet</code>, <code class="font-mono">dt-option</code>, <code class="font-mono">dt-chip</code>, <code class="font-mono">dt-select</code> and <code class="font-mono">dt-row</code> and <code class="font-mono">x-ui.pager</code>. Hidden columns, column order (Columns menu), column widths (drag the edge of a heading), row height, the filter panel and saved views are remembered on this device. Export opens a dialog: rows, columns, CSV or Excel. Shift-click headings to sort by several columns. Focus a row and use ↑ ↓, Space, Enter, E and Del; right-click a row for its menu (<code class="font-mono">x-ui.context-menu</code>); actions confirm with <code class="font-mono">x-ui.toast</code>.</p>

    <x-ui.drawer model="viewing" :title="$viewed['name'] ?? 'Listing'" :sub="$viewed['district'] ?? null" :ids="$rows->pluck('id')">
        @if ($viewed)
            <dl class="grid grid-cols-[110px_1fr] gap-y-2 text-[15px]">
                <dt class="text-muted-foreground">District</dt><dd>{{ $viewed['district'] }}</dd>
                <dt class="text-muted-foreground">Tonnes</dt><dd>{{ \App\Support\Format::number($viewed['tonnes']) }}</dd>
            </dl>
        @endif
        <x-slot:footer><x-ui.button size="sm" wire:click="$set('viewing', null)">Done</x-ui.button></x-slot:footer>
    </x-ui.drawer>

    <x-ui.modal model="confirming" title="Move to the trash?">
        <p class="text-[15px]">It can be restored from Trash for {{ setting('retention.trash_days') }} days.</p>
        <x-slot:footer>
            <x-ui.button variant="default" wire:click="$set('confirming', null)">Cancel</x-ui.button>
            <x-ui.button variant="destructive" wire:click="trashOne({{ (int) $confirming }})">Move to trash</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
