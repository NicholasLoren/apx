<div>
    @php $active = count($areas) + ($from !== '' ? 1 : 0); @endphp
    <x-ui.data-table id="audit" :rows="$rows" :columns="['who' => __('Who'), 'record' => __('Record')]" :search="__('Search action or person')"
                     :filters="2" :active="$active" :selected="$selected" :export="$this->exportDialog()" :label="__('Audit log')"
                     :sorts="['created_at' => __('When'), 'action' => __('Action')]" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="who" :current="$who" :items="['' => __('Everything'), 'mine' => __('My actions')]" :counts="$counts" :label="__('Audit views')" />
        </x-slot:views>
        <x-slot:panel>
            <x-ui.dt-facet :label="__('Area')" :active="count($areas)">
                @foreach ($areaFacet as [$value, $name, $n])
                    <x-ui.dt-option wire:model.live="areas" value="{{ $value }}" :count="$n" wire:key="f-a-{{ $value }}">{{ $name }}</x-ui.dt-option>
                @endforeach
            </x-ui.dt-facet>
            <x-ui.dt-facet :label="__('Since')" :active="$from !== '' ? 1 : 0">
                <label for="audit-from" class="sr-only">{{ __('Since') }}</label>
                <x-ui.input id="audit-from" type="date" wire:model.live="from" class="h-10" />
            </x-ui.dt-facet>
        </x-slot:panel>
        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip :label="__('Search')" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($areas) <x-ui.dt-chip :label="__('Area')" wire:click="$set('areas', [])">{{ collect($areaFacet)->whereIn(0, $areas)->pluck(1)->implode(', ') }}</x-ui.dt-chip> @endif
            @if ($from !== '') <x-ui.dt-chip :label="__('Since')" wire:click="$set('from', '')">{{ $from }}</x-ui.dt-chip> @endif
        </x-slot:chips>
        <x-slot:bulk>
            @if ($canExport) <x-ui.button size="sm" variant="default" class="h-8" x-on:click="$wire.openExport(hidden)"><x-ui.icon name="download" /> {{ __('Export') }}</x-ui.button> @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="history" :title="__('Nothing recorded')">{{ __('Try another search or a wider date range.') }}</x-ui.empty>
        @else
            <x-ui.table :caption="__('Audit log')" min="760px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="action" :sort="$sort" :dir="$dir" filter>{{ __('What') }}</x-ui.th>
                    <x-ui.th data-col="who">{{ __('Who') }}</x-ui.th>
                    <x-ui.th data-col="record">{{ __('Record') }}</x-ui.th>
                    <x-ui.th column="created_at" :sort="$sort" :dir="$dir">{{ __('When') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $e)
                    @php [$verb, $detail] = $e->describe(); @endphp
                    <x-ui.dt-row wire:key="a-{{ $e->id }}" :id="$e->id" :title="ucfirst($verb)" :selected="$selected">
                        <x-ui.dt-select :id="$e->id" :label="__('Select entry ').$e->id" />
                        <td class="max-w-[360px] py-2 pr-3 pl-1">
                            <button type="button" wire:click="$set('viewing', {{ $e->id }})" class="block max-w-full cursor-pointer text-left" tabindex="-1">
                                <span class="block truncate font-semibold hover:text-link">{{ ucfirst($verb) }}</span>
                                <small class="block truncate font-mono text-xs text-muted-foreground">{{ $e->action }}@if ($detail) · {{ $detail }}@endif</small>
                            </button>
                        </td>
                        <td class="px-3 py-2" data-col="who">{{ $e->actor?->name ?? 'System' }}</td>
                        <td class="px-3 py-2 text-muted-foreground" data-col="record">{{ $e->subject_type ? class_basename($e->subject_type).' #'.$e->subject_id : '—' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground"><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->apxDateTime() }}</time></td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu :label="__('Actions for entry :id', ['id' => $e->id])">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $e->id }})">{{ __('Quick view') }}</x-ui.menu-item>
                                @if ($e->actor) <x-ui.menu-item icon="user" wire:click="$set('search', {{ Js::from($e->actor->email) }})">{{ __('Everything by :name', ['name' => $e->actor->name]) }}</x-ui.menu-item> @endif
                                <x-ui.menu-item icon="link" :copy="route('dashboard.audit', ['entry' => $e->id])">{{ __('Copy link') }}</x-ui.menu-item>
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>

    <x-ui.drawer model="viewing" :title="$viewed ? ucfirst($viewed->describe()[0]) : __('Entry')" :sub="$viewed?->action" :ids="$rows->pluck('id')">
        @if ($viewed)
            <dl class="grid grid-cols-[110px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                <dt class="text-muted-foreground">{{ __('When') }}</dt><dd>{{ $viewed->created_at->apxDateTime() }} {{ App\Support\Format::zone($viewed->created_at) }}</dd>
                <dt class="text-muted-foreground">{{ __('Who') }}</dt><dd>{{ $viewed->actor ? $viewed->actor->name.' ('.$viewed->actor->email.')' : __('System') }}</dd>
                <dt class="text-muted-foreground">{{ __('Record') }}</dt><dd>{{ $viewed->subject_type ? class_basename($viewed->subject_type).' #'.$viewed->subject_id : '—' }}</dd>
                <dt class="text-muted-foreground">{{ __('IP') }}</dt><dd class="font-mono text-sm">{{ $viewed->ip ?? 'Cleared after 90 days' }}</dd>
            </dl>
            @if ($viewed->meta)
                <h3 class="mt-6 text-sm font-semibold text-muted-foreground">{{ __('Details') }}</h3>
                <pre class="mt-2 overflow-x-auto rounded border border-border bg-card-head p-3 font-mono text-[13px]">{{ json_encode($viewed->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
            <p class="mt-6 text-sm text-muted-foreground">{{ __('Entries cannot be changed or deleted.') }}</p>
        @endif
    </x-ui.drawer>
</div>
