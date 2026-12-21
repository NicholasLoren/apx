{{--
    APX UI · An active filter shown above a data table, with a button that removes it.
    <x-ui.dt-chip label="Type" wire:click="$set('types', [])">Ore, Tailings</x-ui.dt-chip>
--}}
@props(['label'])

<span class="inline-flex h-7 max-w-full items-center gap-1 rounded-full border border-border bg-card pr-1 pl-2.5 text-[13px]">
    <span class="text-muted-foreground">{{ $label }}:</span> <b class="truncate font-semibold">{{ $slot }}</b>
    <button type="button" {{ $attributes->class('grid size-[22px] flex-none cursor-pointer place-items-center rounded-full text-muted-foreground hover:bg-card-head hover:text-foreground') }} aria-label="{{ __('Remove :label filter', ['label' => $label]) }}">
        <x-ui.icon name="x" class="size-3.5" />
    </button>
</span>
