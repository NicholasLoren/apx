{{--
    APX UI · Tabs: an underline tab bar bound to an Alpine variable in the parent scope.
    Purely visual (NFR-12): switching makes no server request. The parent owns the
    state, so the same bar can filter rows or swap panels.

    <div x-data="{ group: 'all' }">
        <x-ui.tabs model="group" :items="['all' => 'All', 'metals' => 'Metals']" :counts="['all' => 30, 'metals' => 12]"
                   label="Mineral groups" controls="atlas-rows" />
        <div id="atlas-rows" role="tabpanel">…</div>
    </div>

    Props: items (key => label), model (Alpine variable name), counts (key => int, optional),
    label (accessible name), controls (id of the panel), selected (server-side default; first key).
    Keys: ← → move and select, Home / End jump. The underline slides; it jumps under reduced motion.
    On narrow screens the bar scrolls and fades the edge that hides more tabs.
--}}
@props(['items', 'model' => 'tab', 'counts' => [], 'label', 'controls' => null, 'selected' => null])

@php
    $selected ??= array_key_first($items);
    $id = $controls ?? 'tabs-'.\Illuminate\Support\Str::random(6);
@endphp

<div {{ $attributes->class('relative') }}
     x-data="{
        ready: false,
        bar: { x: 0, w: 0 },
        fade: { l: false, r: false },
        edges() {
            const l = $refs.list;
            this.fade = { l: l.scrollLeft > 2, r: l.scrollLeft + l.clientWidth < l.scrollWidth - 2 };
        },
        move(scroll = false) {
            const tab = $refs.list.querySelector('[aria-selected=true]');
            if (! tab) return;
            this.bar = { x: tab.offsetLeft, w: tab.offsetWidth };
            // Scroll the tab strip only, never the page: scrollIntoView would also move the
            // window to the tabs, and this runs on load as well as on a change.
            const l = $refs.list, pad = 16;
            const left = tab.offsetLeft < l.scrollLeft + pad ? tab.offsetLeft - pad
                : tab.offsetLeft + tab.offsetWidth > l.scrollLeft + l.clientWidth - pad ? tab.offsetLeft + tab.offsetWidth - l.clientWidth + pad : null;
            if (scroll && left !== null) l.scrollTo({ left, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        },
        pick(el) { el.focus(); el.click() },
     }"
     x-init="$nextTick(() => { move(); edges(); ready = true })"
     x-effect="{{ $model }}; $nextTick(() => move(ready))"
     @resize.window.debounce.100ms="move(); edges()"
     :data-ready="ready">
    <div x-ref="list" role="tablist" aria-label="{{ $label }}"
         class="apx-no-scrollbar relative flex gap-1 overflow-x-auto"
         :style="(fade.l || fade.r) && `mask-image: linear-gradient(to right, ${fade.l ? 'transparent, black 32px' : 'black'}, ${fade.r ? 'black calc(100% - 32px), transparent' : 'black'})`"
         @scroll.debounce.50ms="edges()"
         @keydown.right.prevent="pick($focus.wrap().getNext())"
         @keydown.left.prevent="pick($focus.wrap().getPrevious())"
         @keydown.home.prevent="pick($focus.getFirst())"
         @keydown.end.prevent="pick($focus.getLast())">
        @foreach ($items as $key => $text)
            @php $isDefault = $key === $selected; @endphp
            <button type="button" role="tab" id="{{ $id }}-tab-{{ $key }}" @if ($controls) aria-controls="{{ $controls }}" @endif
                    @click="{{ $model }} = @js($key)"
                    aria-selected="{{ $isDefault ? 'true' : 'false' }}" :aria-selected="({{ $model }} === @js($key)).toString()"
                    tabindex="{{ $isDefault ? 0 : -1 }}" :tabindex="{{ $model }} === @js($key) ? 0 : -1"
                    class="group/tab relative flex h-11 flex-none cursor-pointer items-center px-1 text-[15px] font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground aria-selected:text-foreground
                           after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary after:opacity-0 aria-selected:after:opacity-100 in-data-[ready=true]:after:hidden
                           focus-visible:outline-offset-[-4px]">
                <span class="flex items-center gap-2 rounded px-2.5 py-1.5 transition-colors group-hover/tab:bg-muted group-aria-selected/tab:bg-transparent">
                    {{ $text }}
                    @isset($counts[$key])
                        <span class="min-w-6 rounded-sm bg-muted px-1.5 py-px text-center font-mono text-xs tabular-nums text-muted-foreground transition-colors group-hover/tab:bg-card group-aria-selected/tab:bg-primary group-aria-selected/tab:text-primary-foreground">{{ $counts[$key] }}</span>
                    @endisset
                </span>
            </button>
        @endforeach

        <span aria-hidden="true" x-show="ready" x-cloak
              class="pointer-events-none absolute bottom-0 left-0 h-0.5 rounded-full bg-primary transition-[translate,width] duration-300 ease-out-expo motion-reduce:transition-none"
              :style="`width: ${bar.w}px; translate: ${bar.x}px 0`"></span>
    </div>
</div>
