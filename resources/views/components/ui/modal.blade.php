{{--
    APX UI · Modal dialog for a short task or a confirmation. Bound to a Livewire
    property with `model`; focus is trapped, Escape and the backdrop close it.
    <x-ui.modal model="editingRoles" title="Change roles"> … <x-slot:footer>…</x-slot:footer></x-ui.modal>
--}}
@props(['model', 'title', 'width' => '520px'])

<div x-data="{ open: $wire.entangle('{{ $model }}').live }" x-show="!! open" x-cloak class="fixed inset-0 z-[60] grid place-items-center p-4"
     @keydown.escape.window="if (open) open = null" role="dialog" aria-modal="true" aria-labelledby="{{ $model }}-modal-title">
    <div x-show="!! open" x-transition.opacity class="absolute inset-0 bg-black/50" @click="open = null"></div>
    <div x-show="!! open" x-trap.noscroll="!! open" x-transition.scale.96 class="relative flex max-h-[90dvh] w-full flex-col rounded border border-border bg-card shadow-2xl" style="max-width: {{ $width }}">
        <div class="flex flex-none items-center gap-3 border-b border-border px-5 py-3.5">
            <h2 id="{{ $model }}-modal-title" class="flex-1 text-lg font-bold [font-stretch:100%] tracking-normal">{{ $title }}</h2>
            <button type="button" @click="open = null" class="grid size-9 cursor-pointer place-items-center rounded hover:bg-card-head" aria-label="{{ __('Close') }}"><x-ui.icon name="x" class="size-5" /></button>
        </div>
        <div {{ $attributes->class('min-h-0 overflow-y-auto p-5') }}>{{ $slot }}</div>
        @isset($footer)
            <div class="flex flex-none flex-wrap justify-end gap-2.5 border-t border-border bg-card-head px-5 py-3">{{ $footer }}</div>
        @endisset
    </div>
</div>
