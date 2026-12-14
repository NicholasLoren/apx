<div>
    <x-ui.card flush>
        <div class="flex flex-wrap items-center gap-3 px-[15px] py-3">
            <x-ui.search id="audit-search" label="Search action or person" wire:model.live.debounce.300ms="search" />
            <label class="sr-only" for="audit-area">Area</label>
            <x-ui.select id="audit-area" wire:model.live="area" class="h-11 w-auto min-w-40" placeholder="All areas">
                @foreach ($areas as $a) <option value="{{ $a }}">{{ ucfirst(str_replace('_', ' ', $a)) }}</option> @endforeach
            </x-ui.select>
            <label for="audit-from" class="flex items-center gap-2 text-sm text-muted-foreground">Since
                <x-ui.input id="audit-from" type="date" wire:model.live="from" class="h-11 w-auto" />
            </label>
            <span class="flex-1"></span>
            <span wire:loading class="text-sm text-muted-foreground">Updating…</span>
            @if ($canExport)
                <x-ui.button variant="default" wire:click="export"><x-ui.icon name="download" /> Export</x-ui.button>
            @endif
        </div>

        @if ($rows->isEmpty())
            <x-ui.empty icon="history" title="Nothing recorded">Try another search or a wider date range.</x-ui.empty>
        @else
            <x-ui.table caption="Audit log" min="760px" class="border-t border-border">
                <x-slot:head>
                    <x-ui.th column="created_at" :sort="$sort" :dir="$dir">When</x-ui.th>
                    <x-ui.th>Who</x-ui.th>
                    <x-ui.th column="action" :sort="$sort" :dir="$dir">What</x-ui.th>
                    <x-ui.th>Record</x-ui.th>
                </x-slot:head>
                @foreach ($rows as $e)
                    <tr wire:key="a-{{ $e->id }}">
                        <td class="py-2.5 pr-3 pl-[15px] whitespace-nowrap text-muted-foreground"><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->timezone('Africa/Kampala')->format('j M Y, H:i') }}</time></td>
                        <td class="px-3 py-2.5">{{ $e->actor?->name ?? 'System' }}</td>
                        <td class="px-3 py-2.5">
                            <button type="button" wire:click="$set('viewing', {{ $e->id }})" class="cursor-pointer text-left font-mono text-sm text-link hover:underline">{{ $e->action }}</button>
                        </td>
                        <td class="py-2.5 pr-[15px] pl-3 text-muted-foreground">{{ $e->subject_type ? class_basename($e->subject_type).' #'.$e->subject_id : '—' }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
        <x-ui.pager :rows="$rows" />
    </x-ui.card>

    <x-ui.drawer model="viewing" :title="$viewed?->action ?? 'Entry'">
        @if ($viewed)
            <dl class="grid grid-cols-[110px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                <dt class="text-muted-foreground">When</dt><dd>{{ $viewed->created_at->timezone('Africa/Kampala')->format('j F Y, H:i:s') }} EAT</dd>
                <dt class="text-muted-foreground">Who</dt><dd>{{ $viewed->actor ? $viewed->actor->name.' ('.$viewed->actor->email.')' : 'System' }}</dd>
                <dt class="text-muted-foreground">Record</dt><dd>{{ $viewed->subject_type ? class_basename($viewed->subject_type).' #'.$viewed->subject_id : '—' }}</dd>
                <dt class="text-muted-foreground">IP</dt><dd class="font-mono text-sm">{{ $viewed->ip ?? 'Cleared after 90 days' }}</dd>
            </dl>
            @if ($viewed->meta)
                <h3 class="mt-6 text-sm font-semibold text-muted-foreground">Details</h3>
                <pre class="mt-2 overflow-x-auto rounded border border-border bg-card-head p-3 font-mono text-[13px]">{{ json_encode($viewed->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
            <p class="mt-6 text-sm text-muted-foreground">Entries cannot be changed or deleted.</p>
        @endif
    </x-ui.drawer>
</div>
