{{-- APX UI · Menu item. `href` makes a link; `danger` colours destructive actions. --}}
@props(['icon' => null, 'href' => null, 'danger' => false])

@php $cls = 'flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-[15px] hover:bg-card-head hover:no-underline focus:bg-card-head focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 '.($danger ? 'text-destructive' : 'text-foreground'); @endphp

@if ($href)
    <a role="menuitem" href="{{ $href }}" {{ $attributes->class($cls) }}>@if ($icon)<x-ui.icon :name="$icon" class="size-4 opacity-70" />@endif {{ $slot }}</a>
@else
    <button role="menuitem" type="button" {{ $attributes->class($cls) }}>@if ($icon)<x-ui.icon :name="$icon" class="size-4 opacity-70" />@endif {{ $slot }}</button>
@endif
