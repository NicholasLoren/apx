{{--
    APX UI · Data table frame for dashboard lists (T-15), used with the WithDataTable trait.
    View tabs on top (plus views people save on this device); a toolbar with Filters, search,
    Columns, row height, Export and refresh; active-filter chips with "Save as view"; a bar for
    the selected rows, with "Select all that match"; an optional filter panel; the table; the pager.
    Hidden columns, row height and whether the filter panel is open are remembered per list (`id`).
    Filters, search and sort live in the URL.

    Rows (x-ui.dt-row) take the keyboard: ↑ ↓ move, Space selects, Enter, O, E and Del run the
    row-menu item with that key, and right-click shows the row menu (x-ui.context-menu).
    `export` takes the list's exportDialog(): an Export button and dialog (rows, columns, CSV or Excel).
    Column headings with data-col can be dragged wider or narrower, and the Columns menu reorders
    them (drag, arrows, Alt ↑ ↓); widths and order are remembered too. Shift-click headings to sort
    by several columns (`sorted` takes WithDataTable::sortList()).
    Right-click elsewhere on the list shows the page menu: the `menu` slot plus refresh, export,
    filters, row height and copy link. On phones the same menu sits behind a "…" button, rows
    turn into a list, and the selection bar sticks to the bottom.

    <x-ui.data-table id="listings" label="Listings" :rows="$rows" :columns="['type' => 'Type']" :hidden="['district']"
                     search="Search listings" :filters="3" :active="$active" :selected="$selected" :export="$this->exportDialog()"
                     :sorts="['title' => 'Title', 'updated_at' => 'Updated']" :sorted="$this->sortList()">
        <x-slot:views>…tabs…</x-slot:views>
        <x-slot:actions>…New listing…</x-slot:actions>
        <x-slot:menu>…page menu items (x-ui.menu-item)…</x-slot:menu>
        <x-slot:panel>…<x-ui.dt-facet>…</x-slot:panel>
        <x-slot:chips>…<x-ui.dt-chip>…</x-slot:chips>
        <x-slot:bulk>…buttons for the selection…</x-slot:bulk>
        <x-ui.table …> cells carry data-col="type" so the Columns menu can hide them </x-ui.table>
    </x-ui.data-table>
--}}
@props(['id', 'rows', 'label' => null, 'columns' => [], 'hidden' => [], 'search' => 'Search', 'filters' => 0, 'active' => 0,
        'selected' => [], 'export' => false, 'sorts' => [], 'sorted' => []])

@php
    $label ??= ucfirst($id);
    $chosen = is_array($selected) ? array_map('intval', $selected) : [];
    $nSel = is_array($selected) ? count($selected) : (int) $selected;
    $pageIds = collect($rows->items())->map(fn ($r) => (int) data_get($r, 'id'))->all();
    $total = $rows->total();
    $pageAll = $pageIds && ! array_diff($pageIds, $chosen);
    $cap = min($total, 1000);
    $tool = 'inline-flex h-[38px] cursor-pointer items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold text-foreground hover:bg-card-head';
@endphp

<div {{ $attributes->class('rounded border border-border bg-card text-card-foreground shadow-panel') }}
     data-dt="{{ $id }}" data-ctx="{{ $label }}" data-ctx-for="{{ $id }}-page-menu"
     x-data="dataTable(@js($id), @js(array_values($hidden)), @js((object) $columns))" :data-dense="dense"
     @keydown="rowKey($event)" @dblclick="rowOpen($event)" @click.capture="rowCheck($event)">
    <style x-text="hidden.map(c => `[data-dt={{ $id }}] [data-col='${c}']{display:none}`).join('')"></style>
    <style x-text="widthCss"></style>

    @isset($views)
        <div class="flex items-center rounded-t border-b border-border bg-card-head px-2.5">
            <div class="min-w-0">{{ $views }}</div>
            <div class="apx-no-scrollbar flex flex-none overflow-x-auto" x-show="saved.length" x-cloak role="tablist" aria-label="{{ __('Saved views') }}">
                <template x-for="v in saved" :key="v.l">
                    <span class="relative -mb-px inline-flex h-11 flex-none items-center border-b-2 border-transparent" :class="isView(v) && 'border-primary'">
                        <button type="button" role="tab" :aria-selected="isView(v).toString()" @click="openView(v)"
                                class="inline-flex h-full cursor-pointer items-center gap-1.5 pr-1 pl-2.5 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground aria-selected:text-foreground">
                            <x-ui.icon name="bookmark" class="size-3.5" /> <span x-text="v.l"></span>
                        </button>
                        <button type="button" @click="deleteView(v)" :aria-label="`Delete view ${v.l}`" title="{{ __('Delete this view') }}"
                                class="mr-1 grid size-6 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card hover:text-foreground"><x-ui.icon name="x" class="size-3" /></button>
                    </span>
                </template>
            </div>
        </div>
    @endisset

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-border px-3 py-2.5">
        @if ($filters)
            <button type="button" @click="toggleFilters()" :aria-pressed="filtersOpen.toString()" aria-controls="{{ $id }}-filters"
                    class="inline-flex h-[38px] cursor-pointer items-center gap-2 rounded border px-3.5 text-sm font-semibold"
                    :class="filtersOpen ? 'border-primary-hover bg-primary text-primary-foreground hover:bg-primary-hover' : 'border-border bg-card text-foreground hover:bg-card-head'">
                <x-ui.icon name="list-filter" class="size-4" /> {{ __('Filters') }}
                @if ($active) <span class="rounded-full px-1.5 font-mono text-xs" :class="filtersOpen ? 'bg-card text-link' : 'bg-primary text-primary-foreground'">{{ $active }}</span> @endif
            </button>
        @endif
        @if ($sorts)
            <x-ui.menu :label="__('Sort')" align="left" class="sm:hidden">
                <x-slot:trigger><span class="{{ $tool }}"><x-ui.icon name="arrow-up-down" class="size-4" /> {{ __('Sort') }}</span></x-slot:trigger>
                <p class="px-3.5 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground">{{ __('Sort by') }}</p>
                @foreach ($sorts as $col => $name)
                    @foreach (['asc' => 'arrow-up', 'desc' => 'arrow-down'] as $d => $icon)
                        <x-ui.menu-item :icon="($sorted[0] ?? null) === [$col, $d] && count($sorted) === 1 ? 'check' : $icon" wire:click="sortTo('{{ $col }}', '{{ $d }}')">{{ $name }}, {{ $d === 'asc' ? 'ascending' : 'descending' }}</x-ui.menu-item>
                    @endforeach
                @endforeach
            </x-ui.menu>
        @endif
        @if ($search !== false)
            <div class="relative w-full max-sm:order-first sm:w-[min(320px,100%)]">
                <label for="{{ $id }}-q" class="sr-only">{{ $search }}</label>
                <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input id="{{ $id }}-q" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ $search }}" autocomplete="off"
                       class="h-[38px] w-full rounded border border-input bg-card pr-3 pl-9 text-[15px] shadow-inset placeholder:text-muted-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-ring/25"
                       @keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $el.focus() }">
            </div>
        @endif
        <span class="flex-1"></span>
        <span wire:loading.delay class="text-sm text-muted-foreground max-sm:hidden">{{ __('Updating…') }}</span>

        @if ($columns)
            <x-ui.menu :label="__('Choose columns')" class="max-sm:hidden">
                <x-slot:trigger><span class="{{ $tool }}"><x-ui.icon name="columns-3" class="size-4" /> {{ __('Columns') }}</span></x-slot:trigger>
                <p class="px-4 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground">{{ __('Show and order columns') }}</p>
                <template x-for="(c, i) in colOrder" :key="c">
                    <div class="group/col flex items-center pr-2 hover:bg-card-head" draggable="true" @dragstart="dragging = c; $event.dataTransfer.effectAllowed = 'move'"
                         @dragover.prevent @drop.prevent="dropCol(c)" @dragend="dragging = null" :class="dragging === c && 'opacity-40'">
                        <x-ui.icon name="grip-vertical" class="ml-1.5 size-4 flex-none cursor-grab text-muted-foreground" />
                        <button type="button" role="menuitemcheckbox" :aria-checked="(! hidden.includes(c)).toString()" @click.stop="toggleCol(c)"
                                @keydown.alt.up.prevent.stop="moveCol(c, -1); $nextTick(() => $el.focus())" @keydown.alt.down.prevent.stop="moveCol(c, 1); $nextTick(() => $el.focus())"
                                class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5 py-2 pr-2 pl-2 text-left text-[15px] focus:bg-card-head focus:outline-none">
                            <span class="grid size-4 flex-none place-items-center rounded-sm border border-input" :class="! hidden.includes(c) && 'border-primary bg-primary text-primary-foreground'">
                                <x-ui.icon name="check" class="size-3" x-show="! hidden.includes(c)" />
                            </span>
                            <span class="truncate" x-text="labels[c]"></span>
                        </button>
                        <button type="button" tabindex="-1" @click.stop="moveCol(c, -1)" :disabled="i === 0" :aria-label="`Move ${labels[c]} up`"
                                class="grid size-7 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card hover:text-foreground disabled:pointer-events-none disabled:opacity-30"><x-ui.icon name="chevron-up" class="size-4" /></button>
                        <button type="button" tabindex="-1" @click.stop="moveCol(c, 1)" :disabled="i === colOrder.length - 1" :aria-label="`Move ${labels[c]} down`"
                                class="grid size-7 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card hover:text-foreground disabled:pointer-events-none disabled:opacity-30"><x-ui.icon name="chevron-down" class="size-4" /></button>
                    </div>
                </template>
                <p class="px-4 pt-1.5 text-xs text-muted-foreground">{{ __('Drag or Alt ↑ ↓ to reorder.') }}</p>
                <hr class="my-1.5 border-border-soft">
                <button type="button" role="menuitem" @click="resetLayout(@js(array_values($hidden)))" class="flex w-full cursor-pointer items-center gap-2.5 px-4 py-2 text-left text-[15px] text-link hover:bg-card-head focus:bg-card-head focus:outline-none">{{ __('Reset to default') }}</button>
            </x-ui.menu>
        @endif
        <button type="button" @click="dense = ! dense" :aria-pressed="dense.toString()" title="{{ __('Row height') }}"
                class="hidden h-[38px] cursor-pointer items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold hover:bg-card-head sm:inline-flex">
            <x-ui.icon name="rows-3" class="size-4" /> <span x-text="dense ? 'Compact' : 'Comfortable'">{{ __('Comfortable') }}</span>
        </button>
        @if ($export)
            <button type="button" x-on:click="$wire.openExport(hidden)" class="{{ $tool }} max-sm:hidden"><x-ui.icon name="download" class="size-4" /> {{ __('Export') }}</button>
        @endif
        <button type="button" wire:click="$refresh" title="{{ __('Refresh') }}" aria-label="{{ __('Refresh') }}"
                class="grid size-[38px] cursor-pointer place-items-center rounded border border-transparent text-muted-foreground hover:border-border hover:bg-card hover:text-foreground max-sm:hidden">
            <x-ui.icon name="refresh-cw" class="size-4" wire:loading.class="animate-spin" wire:target="$refresh" />
        </button>
        {{ $actions ?? '' }}

        {{-- Page menu: right-click on the list, or "…" on phones. --}}
        <x-ui.menu id="{{ $id }}-page-menu" :label="__('More actions for ').mb_strtolower($label)" class="sm:hidden">
            <x-slot:trigger><span class="grid size-[38px] place-items-center rounded border border-border bg-card hover:bg-card-head"><x-ui.icon name="ellipsis" class="size-5" /></span></x-slot:trigger>
            {{ $menu ?? '' }}
            <x-ui.menu-item icon="refresh-cw" wire:click="$refresh">{{ __('Refresh') }}</x-ui.menu-item>
            @if ($export) <x-ui.menu-item icon="download" x-on:click="$wire.openExport(hidden)">{{ __('Export…') }}</x-ui.menu-item> @endif
            @if ($filters) <x-ui.menu-item icon="list-filter" x-on:click="toggleFilters()"><span x-text="filtersOpen ? 'Hide filters' : 'Show filters'">{{ __('Show filters') }}</span></x-ui.menu-item> @endif
            <x-ui.menu-item icon="rows-3" x-on:click="dense = ! dense" class="max-sm:hidden"><span x-text="dense ? 'Comfortable rows' : 'Compact rows'">{{ __('Compact rows') }}</span></x-ui.menu-item>
            @if ($nSel) <x-ui.menu-item icon="x" wire:click="clearSelection">{{ __('Clear selection') }}</x-ui.menu-item> @endif
            <hr class="my-1.5 border-border-soft">
            <x-ui.menu-item icon="link" x-on:click="navigator.clipboard.writeText(location.href).then(() => $dispatch('toast', { message: 'Link copied' }), () => $dispatch('toast', { message: 'Copying is blocked here. Copy the address from the address bar.' }))">{{ __('Copy link to this view') }}</x-ui.menu-item>
        </x-ui.menu>
    </div>

    @isset($chips)
        @if ($chips->hasActualContent() && trim(preg_replace('/<!--.*?-->/s', '', (string) $chips)) !== '')
            <div class="flex flex-wrap items-center gap-1.5 border-b border-border bg-muted px-3 py-2">
                {{ $chips }}
                <button type="button" wire:click="clearFilters" class="h-7 cursor-pointer rounded px-2.5 text-[13px] font-semibold text-link hover:bg-card-head">{{ __('Clear all') }}</button>
                <button type="button" x-show="! naming" @click="naming = true; $nextTick(() => $refs.viewName.focus())"
                        class="inline-flex h-7 cursor-pointer items-center gap-1.5 rounded px-2.5 text-[13px] font-semibold text-link hover:bg-card-head">
                    <x-ui.icon name="bookmark-plus" class="size-3.5" /> {{ __('Save as view') }}
                </button>
                <form x-show="naming" x-cloak @submit.prevent="saveView()" @keydown.escape.stop="naming = false" class="flex items-center gap-1.5">
                    <label for="{{ $id }}-view-name" class="sr-only">{{ __('Name of the view') }}</label>
                    <input id="{{ $id }}-view-name" x-ref="viewName" x-model="viewName" maxlength="40" placeholder="{{ __('e.g. Ore in Kasese') }}" autocomplete="off"
                           class="h-7 w-44 rounded border border-input bg-card px-2 text-[13px] focus-visible:border-ring focus-visible:outline-none">
                    <button type="submit" class="h-7 cursor-pointer rounded bg-primary px-2.5 text-[13px] font-semibold text-primary-foreground hover:bg-primary-hover">{{ __('Save view') }}</button>
                    <button type="button" @click="naming = false" class="h-7 cursor-pointer rounded px-2 text-[13px] font-semibold hover:bg-card-head">{{ __('Cancel') }}</button>
                </form>
            </div>
        @endif
    @endisset

    @if ($nSel)
        <div class="flex flex-wrap items-center gap-2 border-b border-border bg-primary/10 px-3 py-2 text-sm max-sm:fixed max-sm:inset-x-0 max-sm:bottom-0 max-sm:z-30 max-sm:flex-nowrap max-sm:overflow-x-auto max-sm:border-t max-sm:bg-card max-sm:pb-[calc(8px+env(safe-area-inset-bottom))] max-sm:shadow-[0_-4px_14px_rgb(0_0_0/.12)]" role="status" data-bulk>
            <b class="font-bold whitespace-nowrap">{{ __(':n_sel selected', ['n_sel' => $nSel]) }}</b>
            <button type="button" wire:click="clearSelection" class="h-8 cursor-pointer rounded px-2.5 font-semibold hover:bg-card">{{ __('Clear') }}</button>
            <span class="h-[22px] w-px flex-none bg-border"></span>
            {{ $bulk ?? '' }}
        </div>
        @if ($pageAll && $total > count($pageIds) && $nSel < $cap)
            <div class="border-b border-border bg-card-head px-3 py-2 text-center text-sm max-sm:hidden">
                {{ __('All :value on this page are selected.', ['value' => count($pageIds)]) }}
                <button type="button" wire:click="selectMatching" class="cursor-pointer font-semibold text-link hover:underline">{{ __('Select all :value that match', ['value' => \App\Support\Format::number($cap)]) }}</button>
            </div>
        @elseif ($nSel >= $cap && $nSel > count($pageIds))
            <div class="border-b border-border bg-card-head px-3 py-2 text-center text-sm max-sm:hidden">
                {{ $total > 1000 ? __('The first ').\App\Support\Format::number(1000).' of '.\App\Support\Format::number($total).__(' that match are selected.') : __('All ').$nSel.__(' that match are selected.') }}
                <button type="button" wire:click="clearSelection" class="cursor-pointer font-semibold text-link hover:underline">{{ __('Clear selection') }}</button>
            </div>
        @endif
    @endif

    <div @if ($filters) class="grid" :class="filtersOpen && 'md:grid-cols-[230px_minmax(0,1fr)]'" @endif>
        @if ($filters)
            <div id="{{ $id }}-filters" x-show="filtersOpen" x-cloak aria-label="{{ __('Filters') }}" role="group"
                 class="border-b border-border md:max-h-[calc(100dvh-250px)] md:overflow-auto md:border-r md:border-b-0 [scrollbar-width:thin]">
                {{ $panel ?? '' }}
            </div>
        @endif
        <div class="min-w-0">{{ $slot }}</div>
    </div>

    <x-ui.pager :rows="$rows" hints />

    @if (is_array($export))
        {{-- Export dialog (WithDataTable::openExport): rows, columns, format, a preview. --}}
        <x-ui.modal model="exporting" :title="__('Export ').mb_strtolower($label)" width="720px">
            @if ($export['open'] ?? false)
                <div class="grid gap-x-6 gap-y-2 sm:grid-cols-3">
                    <fieldset>
                        <legend class="mb-1 text-sm font-bold">{{ __('Rows') }}</legend>
                        @if ($export['selected']) <x-ui.radio id="{{ $id }}-er-sel" name="{{ $id }}-er" value="selected" wire:model.live="exportRows" :label="__('Selected (').\App\Support\Format::number($export['selected']).')'" /> @endif
                        <x-ui.radio id="{{ $id }}-er-all" name="{{ $id }}-er" value="all" wire:model.live="exportRows" :label="__('All that match (').\App\Support\Format::number($export['all']).')'" />
                        <x-ui.radio id="{{ $id }}-er-page" name="{{ $id }}-er" value="page" wire:model.live="exportRows" :label="__('This page (').$export['page'].')'" />
                    </fieldset>
                    <fieldset>
                        <legend class="mb-1 text-sm font-bold">{{ __('Columns') }}</legend>
                        <x-ui.radio id="{{ $id }}-ec-vis" name="{{ $id }}-ec" value="visible" wire:model.live="exportCols" :label="__('Visible columns (').$export['visible'].')'" />
                        <x-ui.radio id="{{ $id }}-ec-all" name="{{ $id }}-ec" value="all" wire:model.live="exportCols" :label="__('All columns (').$export['columns'].')'" />
                    </fieldset>
                    <fieldset>
                        <legend class="mb-1 text-sm font-bold">{{ __('Format') }}</legend>
                        <x-ui.radio id="{{ $id }}-ef-csv" name="{{ $id }}-ef" value="csv" wire:model.live="exportFormat" :label="__('CSV')" />
                        <x-ui.radio id="{{ $id }}-ef-xlsx" name="{{ $id }}-ef" value="xlsx" wire:model.live="exportFormat" :label="__('Excel (.xlsx)')" />
                    </fieldset>
                </div>
                <h3 class="mt-4 mb-1.5 text-sm font-bold">{{ __('Preview') }} <span class="font-normal text-muted-foreground">{{ __('· first :value rows', ['value' => count($export['preview'])]) }}</span></h3>
                <div class="overflow-x-auto rounded border border-border" wire:loading.class="opacity-50" wire:target="exportRows, exportCols">
                    <table class="w-full font-mono text-xs">
                        <thead class="bg-card-head text-left"><tr>@foreach ($export['headings'] as $h) <th scope="col" class="px-2.5 py-1.5 font-semibold whitespace-nowrap">{{ $h }}</th> @endforeach</tr></thead>
                        <tbody>
                            @forelse ($export['preview'] as $row)
                                <tr class="border-t border-border-soft">@foreach ($row as $v) <td class="max-w-56 truncate px-2.5 py-1.5 whitespace-nowrap">{{ $v }}</td> @endforeach</tr>
                            @empty
                                <tr><td colspan="{{ max(1, count($export['headings'])) }}" class="px-2.5 py-3 text-muted-foreground">{{ __('No rows to export.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-sm text-muted-foreground">
                    @if ($export['background'])
                        <x-ui.icon name="clock" class="inline size-4 align-[-3px]" /> {{ __('This is a big export, so it is prepared in the background: carry on working, and find it under My exports (we email you too). Files stay for :keep_days days.', ['keep_days' => setting('exports.keep_days')]) }}
                    @else
                        {{ __('It downloads straight away.') }}
                    @endif
                    {{ __('Up to :value rows; filter the list for the rest. Every export is written to the audit log.', ['value' => \App\Support\Format::number($export['max'])]) }}
                </p>
            @endif
            <x-slot:footer>
                <x-ui.button variant="default" x-on:click="open = null">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button wire:click="export" wire:loading.attr="disabled" wire:target="export"><x-ui.icon name="download" /> {{ ($export['background'] ?? false) ? __('Prepare export') : __('Download') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
