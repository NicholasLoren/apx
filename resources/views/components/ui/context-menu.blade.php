{{--
    APX UI · Right-click menu for the dashboard (prototype v2). Put it once in the layout.
    Right-click (or long-press, or the menu key on a focused row) inside [data-dash-content]:
    - on an element with data-ctx="Title" it shows that element's [data-ctx-menu] items
      (or the menu with the id in data-ctx-for), the same items as its "…" menu;
    - anywhere else it shows general page actions.
    Shift + right-click keeps the browser's own menu.
--}}
<div x-data="contextMenu" @contextmenu.window="onContext($event)" @apx-context.window="show($event.target, $event.detail.x, $event.detail.y)"
     @touchstart.window.passive="onPress($event)" @touchend.window.passive="clearTimeout(press)" @touchmove.window.passive="clearTimeout(press)"
     @scroll.window.passive="close(false)" @resize.window="close(false)" @click.window="open && ! $refs.panel.contains($event.target) && close(false)">
    <div x-ref="panel" x-show="open" x-cloak role="menu" :aria-label="title || 'Actions'" :style="`left:${x}px;top:${y}px`"
         @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.escape.prevent.stop="close()" @keydown.tab.prevent="close()"
         x-transition:enter="transition duration-100" x-transition:enter-start="scale-[.97] opacity-0"
         class="fixed z-[70] max-h-[70vh] max-w-[300px] min-w-[220px] overflow-auto rounded border border-border bg-card py-1.5 shadow-lg">
        <p x-show="title" x-text="title" class="truncate px-3.5 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground"></p>
        <template x-for="it in items" :key="it.i">
            <div role="none">
                <hr x-show="it.sep" class="my-1.5 border-border-soft">
                <button x-show="! it.sep" type="button" role="menuitem" :disabled="it.disabled" @click="run(it.i)"
                        class="flex min-h-9 pointer-coarse:min-h-11 w-full cursor-pointer items-center gap-2.5 px-3.5 text-left text-[15px] hover:bg-card-head focus:bg-card-head focus:outline-none disabled:cursor-not-allowed disabled:opacity-45"
                        :class="it.danger ? 'text-destructive' : 'text-foreground'">
                    <span x-html="it.icon" class="grid size-4 flex-none place-items-center [&>svg]:size-4"></span>
                    <span x-text="it.label" class="flex-1"></span>
                    <kbd x-show="it.key" x-text="it.key" class="pl-4 font-mono text-xs text-muted-foreground"></kbd>
                </button>
            </div>
        </template>
    </div>

    {{-- General actions, used where nothing more specific is under the pointer. --}}
    <div x-ref="general" hidden>
        <x-ui.menu-item icon="refresh-cw" x-on:click="window.Livewire?.navigate ? Livewire.navigate(location.href) : location.reload()">{{ __('Refresh') }}</x-ui.menu-item>
        <x-ui.menu-item icon="link" x-on:click="navigator.clipboard.writeText(location.href).then(() => $dispatch('toast', { message: 'Link copied' }), () => $dispatch('toast', { message: 'Copying is blocked here. Copy the address from the address bar.' }))">{{ __('Copy link to this page') }}</x-ui.menu-item>
        <x-ui.menu-item icon="search" key="Ctrl K" x-on:click="$dispatch('palette')">{{ __('Search or jump to…') }}</x-ui.menu-item>
        <hr>
        <x-ui.menu-item icon="layout-dashboard" :href="route('dashboard')">{{ __('Overview') }}</x-ui.menu-item>
    </div>
</div>
