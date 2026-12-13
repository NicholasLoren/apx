{{--
    APX UI · Button. Renders <a> when `href` is given (link-button), otherwise <button>.
    Variants: primary, secondary, outline, ghost, accent, destructive, link.
    Sizes: sm, md, lg, icon. Touch targets stay at 44px or more on md/lg/icon (NFR-01).
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
])

@php
    $base = 'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded font-medium transition-colors
             focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring
             disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50
             [&_svg]:size-4 [&_svg]:shrink-0';

    $variants = match ($variant) {
        'primary' => 'bg-primary text-primary-foreground hover:bg-primary-hover',
        'secondary' => 'bg-muted text-foreground hover:bg-stone',
        'outline' => 'border border-input bg-card text-foreground hover:bg-muted',
        'ghost' => 'text-foreground hover:bg-muted',
        'accent' => 'bg-accent text-accent-foreground hover:brightness-95',
        'destructive' => 'bg-destructive text-destructive-foreground hover:brightness-95',
        'link' => 'text-primary underline-offset-4 hover:underline',
        default => throw new InvalidArgumentException("Unknown button variant [{$variant}]"),
    };

    $sizes = match ($size) {
        'sm' => 'h-9 px-3 text-sm',
        'md' => 'h-11 px-4 text-sm',
        'lg' => 'h-12 px-6 text-base',
        'icon' => 'size-11',
        default => throw new InvalidArgumentException("Unknown button size [{$size}]"),
    };

    $classes = "$base $variants ".($variant === 'link' ? 'h-auto px-0' : $sizes);
@endphp

@if ($href)
    <a href="{{ $disabled ? null : $href }}"
       @if ($disabled) aria-disabled="true" role="link" @endif
       {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
