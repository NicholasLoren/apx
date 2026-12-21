{{--
    APX UI · Table heading cell. Pass `column` to make it sortable with WithDataTable:
    it calls sortBy() and announces the order with aria-sort.
    <x-ui.th column="name" :sort="$sort" :dir="$dir">Name</x-ui.th>
    Inside x-ui.data-table it reads the whole sort (`sorted`, WithDataTable::sortList()): shift-click
    adds the column to the sort, and a number shows its place when there are several.
    A sortable or hideable heading (data-col="…") gets a menu:
    sort ascending or descending, clear the sort, filter by it (`filter`), widen, narrow or reset
    its width, hide it. Its right edge can be dragged to resize it (double-click resets).
--}}
@props(['column' => null, 'sort' => '', 'dir' => 'asc', 'align' => 'left', 'filter' => false])
@aware(['sorted' => null])

@php
    $list = is_array($sorted) ? $sorted : ($sort !== '' ? [[$sort, $dir]] : []);
    $at = $column ? array_search($column, array_column($list, 0), true) : false;
    $active = $at !== false;
    $multi = count($list) > 1;
    $dir = $active ? $list[$at][1] : 'asc';
    $col = $attributes->get('data-col');
    $name = trim(strip_tags((string) $slot));
    $menu = ($column || $col) && $name !== '';
@endphp

<th scope="col" @if ($column) aria-sort="{{ $at === 0 ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif
    {{ $attributes->class(['group/th px-3 py-2.5 font-semibold whitespace-nowrap first:pl-[15px] last:pr-[15px]', 'text-right' => $align === 'right']) }}>
    <span @class(['inline-flex items-center gap-0.5', 'flex-row-reverse' => $align === 'right'])>
        @if ($column)
            <button type="button" x-on:click="$wire.sortBy({{ Js::from($column) }}, $event.shiftKey)" title="{{ __('Sort by :value. Shift-click to add it to the sort.', ['value' => mb_strtolower($name)]) }}"
                    class="-mx-1 inline-flex cursor-pointer items-center gap-1 rounded px-1 hover:text-foreground {{ $active ? 'text-foreground' : '' }}">
                {{ $slot }}
                <x-ui.icon :name="$active ? ($dir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="size-3.5 {{ $active ? '' : 'opacity-40' }}" />
                @if ($active && $multi)
                    <span class="grid size-4 place-items-center rounded-full bg-primary font-mono text-[10px] leading-none text-primary-foreground" aria-hidden="true">{{ $at + 1 }}</span>
                    <span class="sr-only">{{ __(', sort :value of :value2, :value3', ['value' => $at + 1, 'value2' => count($list), 'value3' => $dir === 'asc' ? 'ascending' : 'descending']) }}</span>
                @endif
            </button>
        @else
            {{ $slot }}
        @endif
        @if ($menu)
            <x-ui.menu :label="$name.__(' column options')" :align="$align === 'right' ? 'right' : 'left'"
                       class="opacity-0 group-hover/th:opacity-100 group-focus-within/th:opacity-100 has-[[aria-expanded=true]]:opacity-100 max-sm:hidden">
                <x-slot:trigger><span class="grid size-6 place-items-center rounded-sm hover:bg-card"><x-ui.icon name="chevron-down" class="size-3.5" /></span></x-slot:trigger>
                <p class="px-3.5 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground">{{ $name }}</p>
                @if ($column)
                    <x-ui.menu-item icon="arrow-up" wire:click="sortTo('{{ $column }}', 'asc')">{{ __('Sort ascending') }}</x-ui.menu-item>
                    <x-ui.menu-item icon="arrow-down" wire:click="sortTo('{{ $column }}', 'desc')">{{ __('Sort descending') }}</x-ui.menu-item>
                    @if ($list && ! $active && count($list) < 3) <x-ui.menu-item icon="list-plus" wire:click="sortBy('{{ $column }}', true)">{{ __('Add to sort') }}</x-ui.menu-item> @endif
                    @if ($active && $multi) <x-ui.menu-item icon="list-minus" wire:click="unsortBy('{{ $column }}')">{{ __('Remove from sort') }}</x-ui.menu-item> @endif
                    @if ($active) <x-ui.menu-item icon="x" wire:click="clearSort">{{ $multi ? __('Clear all sorting') : __('Clear sort') }}</x-ui.menu-item> @endif
                @endif
                @if ($filter || $col) <hr class="my-1.5 border-border-soft"> @endif
                @if ($filter) <x-ui.menu-item icon="list-filter" x-on:click="openFilters()">{{ __('Filter by :value', ['value' => mb_strtolower($name)]) }}</x-ui.menu-item> @endif
                @if ($col)
                    <x-ui.menu-item icon="move-horizontal" x-on:click="nudgeCol({{ Js::from($col) }}, 40, $el)">{{ __('Make wider') }}</x-ui.menu-item>
                    <x-ui.menu-item icon="fold-horizontal" x-on:click="nudgeCol({{ Js::from($col) }}, -40, $el)">{{ __('Make narrower') }}</x-ui.menu-item>
                    <template x-if="widths[{{ Js::from($col) }}]"><x-ui.menu-item icon="rotate-ccw" x-on:click="resetCol({{ Js::from($col) }})">{{ __('Reset width') }}</x-ui.menu-item></template>
                    <x-ui.menu-item icon="eye-off" x-on:click="hideCol({{ Js::from($col) }}, {{ Js::from($name) }})">{{ __('Hide column') }}</x-ui.menu-item>
                @endif
            </x-ui.menu>
        @endif
    </span>
    @if ($col)
        <span aria-hidden="true" title="{{ __('Drag to resize, double-click to reset') }}" @pointerdown="startSize($event, {{ Js::from($col) }})" @dblclick.stop="resetCol({{ Js::from($col) }})" @click.stop
              class="absolute inset-y-0 -right-[3px] z-[3] w-[7px] cursor-col-resize touch-none after:absolute after:inset-y-2.5 after:left-[3px] after:w-px after:bg-border hover:after:inset-y-0 hover:after:w-0.5 hover:after:bg-primary max-sm:hidden"
              :class="sizing === {{ Js::from($col) }} && 'after:!inset-y-0 after:!w-0.5 after:!bg-primary'"></span>
    @endif
</th>
