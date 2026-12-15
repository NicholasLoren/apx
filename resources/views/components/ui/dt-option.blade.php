{{--
    APX UI · A checkbox option in a filter facet, with how many rows it would match.
    <x-ui.dt-option wire:model.live="types" value="ore" :count="12">Ore</x-ui.dt-option>
--}}
@props(['count' => null])

<label class="flex min-h-8 cursor-pointer items-center gap-2.5 text-sm">
    <input type="checkbox" {{ $attributes->class('size-[17px] flex-none accent-primary') }}>
    <span class="min-w-0 truncate">{{ $slot }}</span>
    @if ($count !== null) <span class="ml-auto pl-2 font-mono text-xs text-muted-foreground">{{ $count }}</span> @endif
</label>
