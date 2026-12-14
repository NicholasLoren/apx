{{--
    APX UI · Drawer (quick view): a panel from the right for reading or editing one
    record without leaving the list. Focus is trapped while open; Escape or the
    backdrop closes it. Bind it to a Livewire property with `model`.
    <x-ui.drawer model="viewing" title="Grace Atim"> … <x-slot:footer>…</x-slot:footer></x-ui.drawer>
--}}
@props(['model', 'title', 'width' => '480px'])

<div x-data="{ open: $wire.entangle('{{ $model }}').live }" x-show="!! open" x-cloak class="fixed inset-0 z-[60]"
     @keydown.escape.window="if (open) open = null" role="dialog" aria-modal="true" aria-labelledby="{{ $model }}-title">
    <div x-show="!! open" x-transition.opacity class="absolute inset-0 bg-black/40" @click="open = null"></div>
    <div x-show="!! open" x-trap.noscroll="!! open" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full"
         class="absolute inset-y-0 right-0 flex w-full flex-col bg-card shadow-2xl" style="max-width: {{ $width }}">
        <div class="flex h-14 flex-none items-center gap-3 border-b border-border px-5">
            <h2 id="{{ $model }}-title" class="min-w-0 flex-1 truncate text-lg font-bold [font-stretch:100%] tracking-normal">{{ $title }}</h2>
            <button type="button" @click="open = null" class="grid size-9 cursor-pointer place-items-center rounded hover:bg-card-head" aria-label="Close"><x-ui.icon name="x" class="size-5" /></button>
        </div>
        <div {{ $attributes->class('min-h-0 flex-1 overflow-y-auto p-5') }}>{{ $slot }}</div>
        @isset($footer)
            <div class="flex flex-none flex-wrap items-center gap-2.5 border-t border-border bg-card-head px-5 py-3">{{ $footer }}</div>
        @endisset
    </div>
</div>
