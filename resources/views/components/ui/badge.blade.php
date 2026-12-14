{{--
    APX UI · Badge: the square Bootstrap-style label.
    Variants: neutral, primary, success, danger, outline, and listing kinds ore, tail, claim, ind.
--}}
@props(['variant' => 'neutral'])

@php
    $variants = match ($variant) {
        'neutral' => 'bg-muted-foreground text-fill-foreground',
        'primary' => 'bg-primary text-primary-foreground',
        'success' => 'bg-up text-up-foreground',
        'danger' => 'bg-destructive text-fill-foreground',
        'outline' => 'border border-border text-muted-foreground',
        'ore' => 'bg-ore text-fill-foreground',
        'tail' => 'bg-tail text-white',
        'claim' => 'bg-claim text-fill-foreground',
        'ind' => 'bg-ind text-fill-foreground',
        default => throw new InvalidArgumentException("Unknown badge variant [{$variant}]"),
    };
@endphp

<span {{ $attributes->class("inline-flex items-center gap-1 whitespace-nowrap rounded-sm px-[7px] pt-0.5 pb-[3px] text-xs font-bold leading-tight [&_svg]:size-3.5 $variants") }}>{{ $slot }}</span>
