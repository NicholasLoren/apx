{{--
    APX UI · Table heading cell. Pass `column` to make it sortable with WithDataTable:
    it calls sortBy() and announces the order with aria-sort.
    <x-ui.th column="name" :sort="$sort" :dir="$dir">Name</x-ui.th>
--}}
@props(['column' => null, 'sort' => '', 'dir' => 'asc', 'align' => 'left'])

@php $active = $column && $sort === $column; @endphp

<th scope="col" @if ($column) aria-sort="{{ $active ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}" @endif
    {{ $attributes->class(['px-3 py-2.5 font-semibold whitespace-nowrap first:pl-[15px] last:pr-[15px]', 'text-right' => $align === 'right']) }}>
    @if ($column)
        <button type="button" wire:click="sortBy('{{ $column }}')" class="-mx-1 inline-flex cursor-pointer items-center gap-1 rounded px-1 hover:text-foreground {{ $active ? 'text-foreground' : '' }}">
            {{ $slot }}
            <x-ui.icon :name="$active ? ($dir === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="size-3.5 {{ $active ? '' : 'opacity-40' }}" />
        </button>
    @else
        {{ $slot }}
    @endif
</th>
