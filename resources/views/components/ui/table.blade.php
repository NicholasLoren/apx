{{--
    APX UI · Table: a scrolling wrapper with a caption for screen readers.
    Put <x-ui.th> cells in the `head` slot and rows in the default slot.
    <x-ui.table caption="Users" min="760px"><x-slot:head>…</x-slot:head> … </x-ui.table>
--}}
@props(['caption', 'min' => '640px'])

<div {{ $attributes->class('relative overflow-x-auto') }}>
    <table class="w-full text-[15px]" style="min-width: {{ $min }}">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead>
            <tr class="bg-card-head text-left text-sm text-muted-foreground">{{ $head }}</tr>
        </thead>
        <tbody class="[&>tr]:border-t [&>tr]:border-border-soft [&>tr:hover]:bg-card-head/50">{{ $slot }}</tbody>
    </table>
</div>
