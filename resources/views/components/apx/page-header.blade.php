{{-- APX · Page header: eyebrow, H1, lead text, optional actions slot. One H1 per page. --}}
@props(['title', 'eyebrow' => null, 'lead' => null])

<div {{ $attributes->class('mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-12 pb-8') }}>
    @if ($eyebrow)
        <p class="mb-3 text-sm font-semibold text-muted-foreground">{{ $eyebrow }}</p>
    @endif
    <h1 class="text-3xl font-extrabold sm:text-4xl lg:text-5xl">{{ $title }}</h1>
    @if ($lead)
        <p class="mt-4 max-w-2xl text-lg text-muted-foreground">{{ $lead }}</p>
    @endif
    @isset($actions)
        <div class="mt-6 flex flex-wrap gap-3">{{ $actions }}</div>
    @endisset
</div>
