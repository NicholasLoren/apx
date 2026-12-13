{{-- APX UI · Input. Forwards every attribute (wire:model, x-*, aria-*). --}}
@props(['type' => 'text', 'invalid' => false])

<input type="{{ $type }}"
       @if ($invalid) aria-invalid="true" @endif
       {{ $attributes->class([
           'block h-11 w-full rounded border border-input bg-card px-3 text-base text-foreground shadow-xs sm:text-sm',
           'placeholder:text-muted-foreground',
           'focus-visible:border-ring focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-ring/30',
           'disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-70',
           'aria-invalid:border-destructive aria-invalid:focus-visible:outline-destructive/30',
       ]) }}>
