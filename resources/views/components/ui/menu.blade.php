{{--
    APX UI · Menu: a button that opens a short list of actions (row "…" menus,
    account menus). Arrow keys move, Escape closes and returns focus.
    <x-ui.menu label="Actions for Grace">
        <x-ui.menu-item icon="pencil" wire:click="edit(4)">Edit</x-ui.menu-item>
    </x-ui.menu>
    Pass a `trigger` slot to replace the default "…" button.
--}}
@props(['label', 'align' => 'right'])

<div {{ $attributes->class('relative inline-block text-left') }} x-data="{ open: false, focus(d) { const i = [...$refs.list.querySelectorAll('[role=menuitem]:not([disabled])')]; const n = i.indexOf(document.activeElement); i[(n + d + i.length) % i.length]?.focus() } }"
     @click.outside="open = false" @keydown.escape.stop="if (open) { open = false; $refs.btn.focus() }">
    <button type="button" x-ref="btn" @click="open = ! open; open && $nextTick(() => focus(1))" :aria-expanded="open.toString()" aria-haspopup="menu" aria-label="{{ $label }}"
            @class(['cursor-pointer rounded', 'grid size-9 place-items-center text-muted-foreground hover:bg-card-head hover:text-foreground' => ! isset($trigger)])>
        {{ $trigger ?? '' }}
        @unless (isset($trigger)) <x-ui.icon name="ellipsis" class="size-5" /> @endunless
    </button>
    <div x-ref="list" x-show="open" x-cloak x-transition.opacity.duration.100ms role="menu" aria-label="{{ $label }}"
         x-anchor.{{ $align === 'right' ? 'bottom-end' : 'bottom-start' }}.offset.4="$refs.btn"
         @keydown.arrow-down.prevent="focus(1)" @keydown.arrow-up.prevent="focus(-1)" @click="open = false"
         data-ctx-menu class="z-50 min-w-48 rounded border border-border bg-card py-1.5 shadow-lg">
        {{ $slot }}
    </div>
</div>
