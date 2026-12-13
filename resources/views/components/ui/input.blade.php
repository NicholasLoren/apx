{{-- APX UI · Input. Forwards every attribute (wire:model, x-*, aria-*). Shakes when it becomes invalid. --}}
@props(['type' => 'text', 'invalid' => false])

<input type="{{ $type }}"
       @if ($invalid) aria-invalid="true" @endif
       {{ $attributes->class('h-11 px-3 block w-full rounded border border-input bg-card text-base text-foreground shadow-inset transition-[border-color,box-shadow] duration-150
           placeholder:text-muted-foreground
           focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20
           disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-70
           aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20') }}>
