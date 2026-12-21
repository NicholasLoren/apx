{{-- Command palette (Ctrl K). Opened by the top bar button through the "palette" window event. --}}
<div x-data="{
        open: false,
        active: 0,
        show() { this.open = true; this.active = 0; this.$nextTick(() => this.$refs.q.focus()) },
        hide() { this.open = false },
        options() { return [...this.$refs.list.querySelectorAll('[role=option]')] },
        move(by) {
            const n = this.options().length;
            if (! n) return;
            this.active = (this.active + by + n) % n;
            this.options()[this.active]?.scrollIntoView({ block: 'nearest' });
        },
        go() { this.options()[this.active]?.click() },
     }"
     @palette.window="show()"
     @keydown.window.ctrl.k.prevent="open ? hide() : show()"
     @keydown.window.meta.k.prevent="open ? hide() : show()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] bg-black/50" @click="hide()"></div>
    <div x-show="open" x-cloak x-transition.origin.top role="dialog" aria-modal="true" aria-label="{{ __('Search or jump to') }}"
         class="fixed top-[12vh] left-1/2 z-[61] w-[min(600px,calc(100vw-24px))] -translate-x-1/2 overflow-hidden rounded border border-border bg-card shadow-menu"
         @keydown.escape.prevent.stop="hide()" x-trap.noscroll="open">
        <div class="flex items-center gap-2.5 border-b border-border px-4">
            <x-ui.icon name="search" class="size-[18px] flex-none text-muted-foreground" />
            <input x-ref="q" type="text" wire:model.live.debounce.150ms="q" @input="active = 0" autocomplete="off" spellcheck="false"
                   role="combobox" aria-expanded="true" aria-controls="palette-list" :aria-activedescendant="'pal-' + active"
                   placeholder="{{ __('Jump to a page, user, listing or request') }}" aria-label="{{ __('Search or jump to') }}"
                   class="h-[52px] w-full bg-transparent text-base outline-none placeholder:text-muted-foreground"
                   @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()">
            <kbd class="rounded-sm border border-b-2 border-border px-1.5 font-mono text-xs text-muted-foreground">Esc</kbd>
        </div>
        <ul id="palette-list" x-ref="list" role="listbox" aria-label="{{ __('Results') }}" class="max-h-[min(420px,60vh)] overflow-y-auto py-1.5">
            @forelse ($results as $i => $r)
                <li wire:key="pal-{{ md5($r['url'].$r['title']) }}">
                    <a href="{{ $r['url'] }}" id="pal-{{ $i }}" role="option" :aria-selected="(active === {{ $i }}).toString()" @mouseenter="active = {{ $i }}"
                       class="flex items-center gap-3 px-4 py-2.5 text-[15px] text-foreground hover:no-underline aria-selected:bg-card-head aria-selected:shadow-[inset_3px_0_0_var(--apx-cta)]">
                        <x-ui.icon :name="$r['icon']" class="size-4 flex-none text-muted-foreground" />
                        <span class="min-w-0 truncate">{{ $r['title'] }}</span>
                        <small class="ml-auto flex-none truncate pl-3 text-[13px] text-muted-foreground">{{ $r['sub'] }}</small>
                    </a>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-sm text-muted-foreground">{{ __('Nothing matches “:q”.', ['q' => $q]) }}</li>
            @endforelse
        </ul>
        <p class="flex gap-4 border-t border-border bg-card-head px-4 py-2 text-xs text-muted-foreground">
            <span><kbd class="font-mono">↑</kbd> <kbd class="font-mono">↓</kbd> {{ __('move') }}</span><span><kbd class="font-mono">Enter</kbd> {{ __('open') }}</span>
            <span class="ml-auto">{{ __('Type two letters to search records') }}</span>
        </p>
    </div>
</div>
