{{--
    APX UI · Pager for Livewire paginators: "1–25 of 140", page size, previous and next.
    <x-ui.pager :rows="$rows" />   (the component uses WithDataTable for perPage)
--}}
@props(['rows', 'sizes' => true])

<div {{ $attributes->class('flex flex-wrap items-center gap-3 border-t border-border bg-card-head px-[15px] py-2.5 text-sm') }}>
    <span class="text-muted-foreground" aria-live="polite">
        @if ($rows->total()) {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }} @else 0 results @endif
    </span>
    @if ($sizes)
        <label class="ml-auto flex items-center gap-2 text-muted-foreground">Rows
            <select wire:model.live="perPage" class="h-9 rounded border border-input bg-card px-2 text-foreground">
                @foreach ([10, 25, 50, 100] as $n) <option value="{{ $n }}">{{ $n }}</option> @endforeach
            </select>
        </label>
    @endif
    <span @class(['flex gap-2', 'ml-auto' => ! $sizes])>
        <x-ui.button size="sm" variant="default" wire:click="previousPage" :disabled="$rows->onFirstPage()" aria-label="Previous page"><x-ui.icon name="chevron-left" /></x-ui.button>
        <x-ui.button size="sm" variant="default" wire:click="nextPage" :disabled="! $rows->hasMorePages()" aria-label="Next page"><x-ui.icon name="chevron-right" /></x-ui.button>
    </span>
</div>
