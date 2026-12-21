{{--
    APX UI · Record page (prototype v2): one user, listing or consultation on its own page.
    A main panel with an optional photo, the heading, labels and actions, tabs and the tab's
    content; a side column with related panels. Previous and next step through the list the
    record belongs to ("3 of 12"; keys K and J). Right-click on the page shows the same actions
    as "More", and their key hints work here too (E, Del).

    <x-ui.record title="Grace Atim" sub="grace@example.com" :position="[3, 12]" :prev="$prevUrl" :next="$nextUrl"
                 :tabs="['overview' => 'Overview', 'activity' => 'Activity']" :tab="$tab">
        <x-slot:avatar>…</x-slot:avatar>   <x-slot:media>…</x-slot:media>
        <x-slot:labels>…badges…</x-slot:labels>
        <x-slot:actions>…buttons…</x-slot:actions>
        <x-slot:more>…x-ui.menu-item…</x-slot:more>
        …content of the current tab…
        <x-slot:side>…x-ui.card panels…</x-slot:side>
    </x-ui.record>
    The tabs set the Livewire property `tab`.
--}}
@props(['title', 'sub' => null, 'position' => null, 'prev' => null, 'next' => null, 'tabs' => [], 'tab' => null, 'one' => 'record'])

@php $nav = 'inline-flex size-[38px] items-center justify-center rounded border border-border bg-card text-foreground hover:bg-card-head hover:no-underline'; @endphp

<div class="grid items-start gap-[18px] xl:grid-cols-[minmax(0,1fr)_320px]" data-ctx="{{ $title }}" data-ctx-for="record-more"
     x-data @keydown.window="if ($event.ctrlKey || $event.metaKey || $event.altKey || $event.target.closest('input, textarea, select, [contenteditable], [role=dialog]')) return;
        const go = { j: 'next', k: 'prev' }[$event.key], key = { e: 'E', E: 'E', Delete: 'Del' }[$event.key];
        const el = go ? $el.querySelector('[data-record-' + go + ']') : key && $el.querySelector('#record-more [data-key=' + key + ']');
        if (el) { $event.preventDefault(); el.click() }">
    <section class="overflow-hidden rounded border border-border bg-card shadow-panel" aria-labelledby="record-title">
        {{ $media ?? '' }}
        <div class="flex flex-wrap items-center gap-4 p-[18px]">
            {{ $avatar ?? '' }}
            <div class="min-w-0 grow basis-[min(100%,26rem)]">
                <h1 id="record-title" class="text-[clamp(22px,2.4vw,30px)] leading-tight font-extrabold text-balance break-words">{{ $title }}</h1>
                <p class="mt-1 text-[15px] text-muted-foreground">
                    {{ $sub }}@if ($position) @if ($sub) · @endif{{ __(':value of :value2 in the list', ['value' => $position[0], 'value2' => $position[1]]) }} @endif
                </p>
                @isset($labels) <div class="mt-2 flex flex-wrap gap-1.5">{{ $labels }}</div> @endisset
            </div>
            <div class="flex flex-wrap items-center gap-2">
                {{ $actions ?? '' }}
                @isset($more)
                    <x-ui.menu id="record-more" :label="__('More actions')">
                        <x-slot:trigger><span class="inline-flex h-[38px] items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold text-foreground hover:bg-card-head"><x-ui.icon name="ellipsis" class="size-4" /> {{ __('More') }}</span></x-slot:trigger>
                        {{ $more }}
                    </x-ui.menu>
                @endisset
                @if ($position)
                    <span class="inline-flex gap-0.5">
                        @if ($prev) <a href="{{ $prev }}" wire:navigate data-record-prev class="{{ $nav }}" aria-label="{{ __('Previous :one', ['one' => $one]) }}" title="{{ __('Previous :one (K)', ['one' => $one]) }}"><x-ui.icon name="chevron-up" class="size-4" /></a>
                        @else <span class="{{ $nav }} pointer-events-none opacity-40" aria-hidden="true"><x-ui.icon name="chevron-up" class="size-4" /></span> @endif
                        @if ($next) <a href="{{ $next }}" wire:navigate data-record-next class="{{ $nav }}" aria-label="{{ __('Next :one', ['one' => $one]) }}" title="{{ __('Next :one (J)', ['one' => $one]) }}"><x-ui.icon name="chevron-down" class="size-4" /></a>
                        @else <span class="{{ $nav }} pointer-events-none opacity-40" aria-hidden="true"><x-ui.icon name="chevron-down" class="size-4" /></span> @endif
                    </span>
                @endif
            </div>
        </div>
        @if ($tabs)
            <div class="border-b border-border px-3">
                <x-ui.dt-views model="tab" :current="$tab" :items="$tabs" :label="__('Parts of this ').$one" />
            </div>
        @endif
        <div {{ $attributes->class('p-[18px]') }}>{{ $slot }}</div>
    </section>
    @isset($side)
        <aside class="grid gap-[18px]">{{ $side }}</aside>
    @endisset
</div>
