{{--
    APX UI · Empty state: says what is missing and what to do next.
    <x-ui.empty icon="users" title="No users match">Try another search. <x-slot:action>…</x-slot:action></x-ui.empty>
--}}
@props(['icon' => 'inbox', 'title'])

<div {{ $attributes->class('px-[15px] py-12 text-center') }}>
    <x-ui.icon :name="$icon" class="mx-auto size-8 text-muted-foreground" />
    <p class="mt-3 font-semibold">{{ $title }}</p>
    @if (trim($slot))
        <p class="mx-auto mt-1 max-w-md text-sm text-muted-foreground">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
