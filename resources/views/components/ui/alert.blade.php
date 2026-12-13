{{-- APX UI · Alert. Variants: info, success, warning, danger. --}}
@props(['variant' => 'info', 'title' => null])

@php
    [$classes, $icon, $role] = match ($variant) {
        'info' => ['border-border bg-card text-foreground', 'info', 'status'],
        'success' => ['border-primary/30 bg-primary-soft text-primary', 'circle-check', 'status'],
        'warning' => ['border-accent/30 bg-accent-soft text-accent-strong', 'triangle-alert', 'status'],
        'danger' => ['border-destructive/30 bg-destructive-soft text-destructive', 'circle-alert', 'alert'],
        default => throw new InvalidArgumentException("Unknown alert variant [{$variant}]"),
    };
@endphp

<div role="{{ $role }}" {{ $attributes->class("flex gap-3 rounded-lg border p-4 text-sm $classes") }}>
    <x-ui.icon :name="$icon" class="mt-0.5 size-4 shrink-0" />
    <div class="space-y-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
