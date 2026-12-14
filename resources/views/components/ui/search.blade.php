{{--
    APX UI · Search box with an icon and a visually hidden label.
    <x-ui.search id="user-search" label="Search users" wire:model.live.debounce.300ms="search" />
--}}
@props(['id', 'label', 'placeholder' => null])

<div class="relative w-full max-w-sm">
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
    <x-ui.input :id="$id" type="search" :placeholder="$placeholder ?? $label" {{ $attributes->class('pl-9') }} />
</div>
