{{-- APX UI · Alert. Variants: info, success, warning, danger. --}}
@props(['variant' => 'info', 'title' => null])

@php
    [$classes, $icon, $role] = match ($variant) {
        'info' => ['border-link/40 bg-link/8', 'info', 'status'],
        'success' => ['border-up/40 bg-up/10', 'circle-check', 'status'],
        'warning' => ['border-claim/40 bg-claim/10', 'triangle-alert', 'status'],
        'danger' => ['border-destructive/40 bg-destructive/10', 'circle-alert', 'alert'],
        default => throw new InvalidArgumentException("Unknown alert variant [{$variant}]"),
    };
@endphp

<div role="{{ $role }}" {{ $attributes->class("flex gap-3 rounded border p-3.5 text-[15px] text-foreground $classes") }}>
    <x-ui.icon :name="$icon" class="mt-0.5 size-4 shrink-0" />
    <div class="space-y-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
