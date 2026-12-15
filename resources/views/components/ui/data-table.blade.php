{{--
    APX UI · Data table frame for dashboard lists (T-15), used with the WithDataTable trait.
    View tabs on top; a toolbar with Filters, search, Columns, row height, Export and refresh;
    active-filter chips; a bar for the selected rows; an optional filter panel on the left;
    the table; and the pager. Hidden columns, row height and whether the filter panel is open
    are remembered on this device per list (`id`). Filters, search and sort live in the URL.

    <x-ui.data-table id="listings" :rows="$rows" :columns="['type' => 'Type', 'seller' => 'Seller']" :hidden="['district']"
                     search="Search listings" :filters="3" :active="$active" :selected="count($selected)" export>
        <x-slot:views>…tabs…</x-slot:views>
        <x-slot:actions>…New listing…</x-slot:actions>
        <x-slot:panel>…<x-ui.dt-facet>…</x-slot:panel>
        <x-slot:chips>…<x-ui.dt-chip>…</x-slot:chips>
        <x-slot:bulk>…buttons for the selection…</x-slot:bulk>
        <x-ui.table …> cells carry data-col="type" so the Columns menu can hide them </x-ui.table>
    </x-ui.data-table>

    Props: id, rows (paginator), columns (key => label: the ones people may hide), hidden (hidden
    by default), search (label; false for none), filters (number of facets; 0 hides the button),
    active (number of active filters), selected (number of selected rows), export (shows Export).
--}}
@props(['id', 'rows', 'columns' => [], 'hidden' => [], 'search' => 'Search', 'filters' => 0, 'active' => 0, 'selected' => 0, 'export' => false])

<div {{ $attributes->class('rounded border border-border bg-card text-card-foreground shadow-panel') }}
     data-dt="{{ $id }}"
     x-data="{
        key: 'apx-dt-{{ $id }}',
        showF: true, sheet: false, wide: matchMedia('(min-width: 768px)').matches, dense: false, hidden: @js(array_values($hidden)),
        init() {
            try { Object.assign(this, JSON.parse(localStorage.getItem(this.key)) ?? {}) } catch {}
            matchMedia('(min-width: 768px)').addEventListener('change', e => this.wide = e.matches);
            this.$watch('showF', () => this.save()); this.$watch('dense', () => this.save()); this.$watch('hidden', () => this.save());
        },
        save() { try { localStorage.setItem(this.key, JSON.stringify({ showF: this.showF, dense: this.dense, hidden: this.hidden })) } catch {} },
        get filtersOpen() { return this.wide ? this.showF : this.sheet },
        toggleFilters() { this.wide ? this.showF = ! this.showF : this.sheet = ! this.sheet },
        toggleCol(c) { this.hidden = this.hidden.includes(c) ? this.hidden.filter(x => x !== c) : [...this.hidden, c] },
     }"
     :data-dense="dense">
    <style x-text="hidden.map(c => `[data-dt={{ $id }}] [data-col='${c}']{display:none}`).join('')"></style>

    @isset($views)
        <div class="rounded-t border-b border-border bg-card-head px-2.5">{{ $views }}</div>
    @endisset

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-border px-3 py-2.5">
        @if ($filters)
            <button type="button" @click="toggleFilters()" :aria-pressed="filtersOpen.toString()" aria-controls="{{ $id }}-filters"
                    class="inline-flex h-[38px] cursor-pointer items-center gap-2 rounded border px-3.5 text-sm font-semibold"
                    :class="filtersOpen ? 'border-primary-hover bg-primary text-primary-foreground hover:bg-primary-hover' : 'border-border bg-card text-foreground hover:bg-card-head'">
                <x-ui.icon name="list-filter" class="size-4" /> Filters
                @if ($active) <span class="rounded-full px-1.5 font-mono text-xs" :class="filtersOpen ? 'bg-card text-link' : 'bg-primary text-primary-foreground'">{{ $active }}</span> @endif
            </button>
        @endif
        @if ($search !== false)
            <div class="relative w-full sm:w-[min(320px,100%)]">
                <label for="{{ $id }}-q" class="sr-only">{{ $search }}</label>
                <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input id="{{ $id }}-q" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ $search }}" autocomplete="off"
                       class="h-[38px] w-full rounded border border-input bg-card pr-3 pl-9 text-[15px] shadow-inset placeholder:text-muted-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/25"
                       @keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $el.focus() }">
            </div>
        @endif
        <span class="flex-1"></span>
        <span wire:loading.delay class="text-sm text-muted-foreground">Updating…</span>

        @if ($columns)
            <x-ui.menu label="Choose columns" class="max-sm:hidden">
                <x-slot:trigger><span class="inline-flex h-[38px] items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold text-foreground hover:bg-card-head"><x-ui.icon name="columns-3" class="size-4" /> Columns</span></x-slot:trigger>
                <p class="px-4 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground">Show columns</p>
                @foreach ($columns as $key => $label)
                    <button type="button" role="menuitemcheckbox" :aria-checked="(! hidden.includes(@js($key))).toString()" @click.stop="toggleCol(@js($key))"
                            class="flex w-full cursor-pointer items-center gap-2.5 px-4 py-2 text-left text-[15px] hover:bg-card-head">
                        <span class="grid size-4 place-items-center rounded-sm border border-input" :class="! hidden.includes(@js($key)) && 'border-primary bg-primary text-primary-foreground'">
                            <x-ui.icon name="check" class="size-3" x-show="! hidden.includes({{ Js::from($key) }})" />
                        </span>
                        {{ $label }}
                    </button>
                @endforeach
            </x-ui.menu>
        @endif
        <button type="button" @click="dense = ! dense" :aria-pressed="dense.toString()" title="Row height"
                class="hidden h-[38px] cursor-pointer items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold hover:bg-card-head sm:inline-flex">
            <x-ui.icon name="rows-3" class="size-4" /> <span x-text="dense ? 'Compact' : 'Comfortable'">Comfortable</span>
        </button>
        @if ($export)
            <button type="button" wire:click="export" class="inline-flex h-[38px] cursor-pointer items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold hover:bg-card-head">
                <x-ui.icon name="download" class="size-4" /> Export
            </button>
        @endif
        <button type="button" wire:click="$refresh" title="Refresh" aria-label="Refresh"
                class="grid size-[38px] cursor-pointer place-items-center rounded border border-transparent text-muted-foreground hover:border-border hover:bg-card hover:text-foreground">
            <x-ui.icon name="refresh-cw" class="size-4" wire:loading.class="animate-spin" wire:target="$refresh" />
        </button>
        {{ $actions ?? '' }}
    </div>

    @isset($chips)
        @if ($chips->hasActualContent() && trim(preg_replace('/<!--.*?-->/s', '', (string) $chips)) !== '')
            <div class="flex flex-wrap items-center gap-1.5 border-b border-border bg-muted px-3 py-2">
                {{ $chips }}
                <button type="button" wire:click="clearFilters" class="h-7 cursor-pointer rounded px-2.5 text-[13px] font-semibold text-link hover:bg-card-head">Clear all</button>
            </div>
        @endif
    @endisset

    @if ($selected)
        <div class="flex flex-wrap items-center gap-2 border-b border-border bg-primary/10 px-3 py-2 text-sm" role="status">
            <b class="font-bold">{{ $selected }} selected</b>
            <button type="button" wire:click="clearSelection" class="h-8 cursor-pointer rounded px-2.5 font-semibold hover:bg-card">Clear</button>
            <span class="h-[22px] w-px bg-border"></span>
            {{ $bulk ?? '' }}
        </div>
    @endif

    <div @if ($filters) class="grid" :class="filtersOpen && 'md:grid-cols-[230px_minmax(0,1fr)]'" @endif>
        @if ($filters)
            <div id="{{ $id }}-filters" x-show="filtersOpen" x-cloak aria-label="Filters" role="group"
                 class="border-b border-border md:max-h-[calc(100dvh-250px)] md:overflow-auto md:border-r md:border-b-0 [scrollbar-width:thin]">
                {{ $panel ?? '' }}
            </div>
        @endif
        <div class="min-w-0">{{ $slot }}</div>
    </div>

    <x-ui.pager :rows="$rows" />
</div>
