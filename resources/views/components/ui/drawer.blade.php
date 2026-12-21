{{--
    APX UI · Drawer (quick view): a panel from the right for reading or editing one
    record without leaving the list. Focus is trapped while open; Escape or the
    backdrop closes it. Bind it to a Livewire property with `model`.
    <x-ui.drawer model="viewing" title="Grace Atim" sub="grace@example.com" :ids="$rows->pluck('id')">
        … <x-slot:more>…menu items…</x-slot:more> <x-slot:footer>…</x-slot:footer>
    </x-ui.drawer>
    `ids` (the rows on the page, in order) adds previous and next buttons and the J and K keys.
--}}
@props(['model', 'title', 'sub' => null, 'width' => '480px', 'ids' => null])

@php $ids = $ids === null ? null : collect($ids)->map(fn ($i) => (int) $i)->values()->all(); @endphp

<div x-data="{ open: $wire.entangle('{{ $model }}').live, ids: @js($ids), step(d) { const i = (this.ids ?? []).indexOf(Number(this.open)); if (i > -1 && this.ids[i + d] !== undefined) this.open = this.ids[i + d] } }"
     x-show="!! open" x-cloak class="fixed inset-0 z-[60]"
     @keydown.escape.window="if (open) open = null" role="dialog" aria-modal="true" aria-labelledby="{{ $model }}-title">
    <div x-show="!! open" x-transition.opacity class="absolute inset-0 bg-black/40" @click="open = null"></div>
    <div x-show="!! open" x-trap.noscroll="!! open" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full"
         @keydown="if (ids && ! $event.target.closest('input, textarea, select') && ! $event.ctrlKey && ! $event.metaKey && ['j', 'k'].includes($event.key)) step($event.key === 'j' ? 1 : -1)"
         class="absolute inset-y-0 right-0 flex w-full flex-col bg-card shadow-2xl" style="max-width: {{ $width }}">
        <div class="flex min-h-14 flex-none items-center gap-1.5 border-b border-border bg-card-head py-2 pr-3 pl-5" :class="ids && 'pl-3'">
            @if ($ids !== null)
                <button type="button" @click="step(-1)" :disabled="ids.indexOf(Number(open)) < 1" title="{{ __('Previous (K)') }}" aria-label="{{ __('Previous') }}"
                        class="grid size-8 flex-none cursor-pointer place-items-center rounded hover:bg-card disabled:pointer-events-none disabled:opacity-35"><x-ui.icon name="chevron-up" class="size-4" /></button>
                <button type="button" @click="step(1)" :disabled="ids.indexOf(Number(open)) < 0 || ids.indexOf(Number(open)) >= ids.length - 1" title="{{ __('Next (J)') }}" aria-label="{{ __('Next') }}"
                        class="grid size-8 flex-none cursor-pointer place-items-center rounded hover:bg-card disabled:pointer-events-none disabled:opacity-35"><x-ui.icon name="chevron-down" class="size-4" /></button>
            @endif
            <div class="ml-1 min-w-0 flex-1">
                <h2 id="{{ $model }}-title" class="truncate text-lg font-bold [font-stretch:100%] tracking-normal">{{ $title }}</h2>
                @if ($sub) <p class="truncate text-sm text-muted-foreground">{{ $sub }}</p> @endif
            </div>
            @isset($more)
                <x-ui.menu :label="__('More actions')">{{ $more }}</x-ui.menu>
            @endisset
            <button type="button" @click="open = null" class="grid size-9 cursor-pointer place-items-center rounded hover:bg-card" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
        </div>
        <div {{ $attributes->class('min-h-0 flex-1 overflow-y-auto p-5') }}>{{ $slot }}</div>
        @isset($footer)
            <div class="flex flex-none flex-wrap items-center gap-2.5 border-t border-border bg-card-head px-5 py-3">
                {{ $footer }}
                @if ($ids !== null) <span class="ml-auto hidden text-xs text-muted-foreground sm:inline"><kbd class="font-mono">J</kbd> <kbd class="font-mono">K</kbd> {{ __('next and previous') }}</span> @endif
            </div>
        @endisset
    </div>
</div>
