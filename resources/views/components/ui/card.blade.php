{{--
    APX UI · Card (Bootstrap "panel"): optional grey heading strip with `title`
    or a `heading` slot, a body, and an optional `footer` strip.
    Pass `flush` to remove body padding (tables, lists, images).
--}}
@props(['title' => null, 'description' => null, 'flush' => false, 'level' => 'h2'])

<div {{ $attributes->class('rounded border border-border bg-card text-card-foreground shadow-panel') }}>
    @if ($title || isset($heading))
        <div class="flex flex-wrap items-center gap-3 rounded-t border-b border-border bg-card-head px-[15px] py-2.5">
            @if ($title)
                <{{ $level }} class="text-base font-bold [font-stretch:100%] tracking-normal">{{ $title }}</{{ $level }}>
            @endif
            {{ $heading ?? '' }}
        </div>
    @endif
    @if ($description)
        <p class="px-[15px] pt-3 text-sm text-muted-foreground">{{ $description }}</p>
    @endif
    <div @class(['p-[15px]' => ! $flush])>{{ $slot }}</div>
    @isset($footer)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-b border-t border-border bg-card-head px-[15px] py-2.5 text-[15px]">{{ $footer }}</div>
    @endisset
</div>
