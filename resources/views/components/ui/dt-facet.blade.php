{{--
    APX UI · One group in a data table's filter panel: a heading that folds, with the number of
    options chosen. Put <x-ui.dt-option> rows inside.
    <x-ui.dt-facet label="Type" :active="count($types)"> … </x-ui.dt-facet>
--}}
@props(['label', 'active' => 0, 'open' => true])

<details {{ $attributes->class('group/facet border-b border-border-soft') }} @if ($open || $active) open @endif>
    <summary class="flex cursor-pointer list-none items-center gap-1.5 px-3.5 py-[11px] text-sm font-semibold [&::-webkit-details-marker]:hidden">
        {{ $label }}
        @if ($active) <span class="rounded-full bg-primary px-1.5 font-mono text-xs text-primary-foreground">{{ $active }}</span> @endif
        <x-ui.icon name="chevron-down" class="ml-auto size-3.5 text-muted-foreground transition-transform group-not-open/facet:-rotate-90" />
    </summary>
    <div class="px-3.5 pb-3">{{ $slot }}</div>
</details>
