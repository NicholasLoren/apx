{{--
    APX UI · Pager for Livewire paginators: page size, "1–25 of 140" and numbered pages.
    <x-ui.pager :rows="$rows" />   (the component uses WithDataTable for perPage)
    Pass :sizes="false" when the list has a fixed page size, and `hints` to list the row keys.
--}}
@props(['rows', 'sizes' => true, 'hints' => false])

@php
    $last = $rows->lastPage();
    $cur = $rows->currentPage();
    $pages = [];
    foreach (range(1, max(1, $last)) as $i) {
        if ($i === 1 || $i === $last || abs($i - $cur) <= 1) {
            $pages[] = $i;
        } elseif (end($pages) !== '…') {
            $pages[] = '…';
        }
    }
    $btn = 'grid h-8 min-w-8 pointer-coarse:h-11 pointer-coarse:min-w-11 cursor-pointer place-items-center rounded border border-transparent px-2 font-mono text-[13px] hover:border-border hover:bg-card disabled:pointer-events-none disabled:opacity-40';
@endphp

<div {{ $attributes->class('flex flex-wrap items-center gap-x-4 gap-y-2 rounded-b border-t border-border px-3 py-2 text-sm text-muted-foreground') }}>
    @if ($sizes)
        <label class="flex items-center gap-2">{{ __('Rows') }}
            <select wire:model.live="perPage" class="h-8 rounded border border-border bg-card px-1.5 text-foreground">
                @foreach ([10, 25, 50, 100] as $n) <option value="{{ $n }}">{{ $n }}</option> @endforeach
            </select>
        </label>
    @endif
    <span aria-live="polite">
        @if ($rows->total()) <b class="font-semibold text-foreground">{{ $rows->firstItem() }}–{{ $rows->lastItem() }}</b> {{ __('of :total', ['total' => $rows->total()]) }} @else {{ __('0 results') }} @endif
    </span>
    @if ($hints && $rows->total())
        <span class="hidden items-center gap-3 text-xs xl:flex" aria-hidden="true">
            @foreach (['↑ ↓' => 'move', 'Space' => 'select', 'Enter' => 'quick view', 'O' => 'open', 'E' => 'edit', 'Del' => 'delete'] as $k => $what)
                <span><kbd class="rounded-sm border border-border bg-card px-1 font-mono">{{ $k }}</kbd> {{ $what }}</span>
            @endforeach
            <span>{{ __('right-click for more') }}</span>
        </span>
    @endif
    <nav class="ml-auto flex items-center gap-0.5" aria-label="{{ __('Pages') }}">
        <button type="button" class="{{ $btn }}" wire:click="previousPage('{{ $rows->getPageName() }}')" @disabled($rows->onFirstPage()) aria-label="{{ __('Previous page') }}"><x-ui.icon name="chevron-left" class="size-4" /></button>
        @foreach ($pages as $p)
            @if ($p === '…')
                <span class="px-1">…</span>
            @else
                <button type="button" wire:click="gotoPage({{ $p }}, '{{ $rows->getPageName() }}')" @if ($p === $cur) aria-current="page" @endif
                        class="{{ $btn }} aria-[current=page]:border-primary aria-[current=page]:bg-primary aria-[current=page]:text-primary-foreground">{{ $p }}</button>
            @endif
        @endforeach
        <button type="button" class="{{ $btn }}" wire:click="nextPage('{{ $rows->getPageName() }}')" @disabled(! $rows->hasMorePages()) aria-label="{{ __('Next page') }}"><x-ui.icon name="chevron-right" class="size-4" /></button>
    </nav>
</div>
