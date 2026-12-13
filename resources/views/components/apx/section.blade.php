{{-- APX · Section: consistent width and spacing, optional H2 and intro. --}}
@props(['title' => null, 'intro' => null, 'id' => null])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class('mx-auto max-w-6xl px-4 py-10 sm:px-6') }}>
    @if ($title)
        <h2 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h2>
    @endif
    @if ($intro)
        <p class="mt-2 max-w-2xl text-muted-foreground">{{ $intro }}</p>
    @endif
    <div @class(['mt-6' => $title || $intro])>{{ $slot }}</div>
</section>
