{{--
    APX UI · Button. Renders <a> when `href` is given (link-button), otherwise <button>.
    Variants: primary, default, ghost, ghost-danger (quiet destructive), destructive, link, inverse.
    Sizes: sm, md, lg, icon. md/lg/icon keep a 44px+ touch target (NFR-01).
    `ping` adds the soft ping ring used on primary calls to action (D-05).
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'ping' => false,
])

@php
    $base = 'inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded border font-semibold no-underline
             transition-[background-color,border-color,color,transform] duration-200 active:translate-y-px hover:no-underline
             focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring
             disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50
             [&_svg]:size-4 [&_svg]:shrink-0';

    $variants = match ($variant) {
        'primary' => 'border-transparent bg-primary text-primary-foreground hover:bg-primary-hover',
        'default' => 'border-border bg-card text-foreground hover:bg-card-head',
        'ghost' => 'border-transparent bg-transparent text-foreground hover:bg-card-head',
        'ghost-danger' => 'border-transparent bg-transparent text-destructive hover:bg-destructive/10',
        'destructive' => 'border-transparent bg-destructive text-fill-foreground hover:brightness-95',
        'inverse' => 'border-white/30 bg-transparent text-white hover:bg-white/10',
        'link' => 'border-transparent bg-transparent text-link underline-offset-4 hover:underline',
        default => throw new InvalidArgumentException("Unknown button variant [{$variant}]"),
    };

    $sizes = match ($size) {
        'sm' => 'h-9 px-3 text-sm',
        'md' => 'min-h-11 px-[18px] text-[15px]',
        'lg' => 'min-h-[52px] px-6 text-base',
        'icon' => 'size-11',
        default => throw new InvalidArgumentException("Unknown button size [{$size}]"),
    };

    $classes = "$base $variants ".($variant === 'link' ? 'h-auto px-0' : $sizes).($ping ? ' apx-ping' : '');
@endphp

@if ($href)
    <a href="{{ $disabled ? null : $href }}"
       @if ($disabled) aria-disabled="true" role="link" @endif
       {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
