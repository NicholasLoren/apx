{{-- APX UI · Badge. Variants: neutral, primary, success, warning, danger, outline. --}}
@props(['variant' => 'neutral'])

@php
    $variants = match ($variant) {
        'neutral' => 'bg-muted text-foreground',
        'primary' => 'bg-primary text-primary-foreground',
        'success' => 'bg-primary-soft text-primary',
        'warning' => 'bg-accent-soft text-accent-strong',
        'danger' => 'bg-destructive-soft text-destructive',
        'outline' => 'border border-border text-foreground',
        default => throw new InvalidArgumentException("Unknown badge variant [{$variant}]"),
    };
@endphp

<span {{ $attributes->class("inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium [&_svg]:size-3.5 $variants") }}>{{ $slot }}</span>
