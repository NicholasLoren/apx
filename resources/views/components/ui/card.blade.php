{{-- APX UI · Card. Optional `title`/`description` header and `footer` slot. --}}
@props(['title' => null, 'description' => null])

<div {{ $attributes->class('rounded-lg border border-border bg-card text-card-foreground shadow-xs') }}>
    @if ($title || $description)
        <div class="space-y-1 px-6 pt-6">
            @if ($title)
                <h3 class="text-lg font-semibold leading-tight">{{ $title }}</h3>
            @endif
            @if ($description)
                <p class="text-sm text-muted-foreground">{{ $description }}</p>
            @endif
        </div>
    @endif
    <div class="p-6">{{ $slot }}</div>
    @isset($footer)
        <div class="flex items-center gap-3 border-t border-border px-6 py-4">{{ $footer }}</div>
    @endisset
</div>
