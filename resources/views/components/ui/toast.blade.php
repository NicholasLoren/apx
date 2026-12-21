{{--
    APX UI · Toasts: short confirmations at the bottom of the screen, gone after 6 seconds; one with
    Undo stays until `until` (a Unix time: the undo window from Settings → General).
    Put it once in the layout. From Livewire: $this->dispatch('toast', message: 'Saved');
    with undo: …, undo: $this->getId() calls undo() on that component when Undo is pressed.
    From Alpine: $dispatch('toast', { message: 'Link copied' }).
    After a redirect: session()->flash('toast', 'Moved to the trash.').
--}}
<div x-data="{
        items: [], n: 0,
        push(d) { const id = ++this.n; this.items = [...this.items.slice(-2), { id, message: d.message ?? '', undo: d.undo ?? null }]; setTimeout(() => this.drop(id), d.undo && d.until ? Math.max(6000, d.until * 1000 - Date.now()) : 6000) },
        drop(id) { this.items = this.items.filter(t => t.id !== id) },
        undo(t) { this.drop(t.id); window.Livewire?.find(t.undo)?.call('undo') },
     }" @toast.window="push($event.detail)" @if (session('toast')) x-init="push({ message: @js(session('toast')) })" @endif
     class="pointer-events-none fixed inset-x-0 bottom-5 z-[80] flex flex-col items-center gap-2 px-4" role="status" aria-live="polite">
    <template x-for="t in items" :key="t.id">
        <div x-transition:enter="transition duration-300" x-transition:enter-start="translate-y-6 opacity-0" x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
             class="pointer-events-auto flex max-w-[min(560px,100%)] items-center gap-3.5 rounded bg-foreground py-2 pr-2 pl-4 text-[15px] text-background shadow-2xl">
            <span x-text="t.message" class="py-1"></span>
            <button type="button" x-show="t.undo" @click="undo(t)" class="h-8 flex-none cursor-pointer rounded border border-background/35 px-2.5 font-semibold hover:bg-background/10">{{ __('Undo') }}</button>
            <button type="button" @click="drop(t.id)" class="grid size-8 flex-none cursor-pointer place-items-center rounded opacity-70 hover:opacity-100" aria-label="{{ __('Dismiss') }}"><x-ui.icon name="x" class="size-4" /></button>
        </div>
    </template>
</div>
