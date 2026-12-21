{{-- APX · Listing card (Bootstrap "thumbnail"). Photo lazy-loads over a blurred placeholder. --}}
@props(['listing', 'level' => 'h3'])

@php
    // Real listings pass `photo` (uploaded, already cropped); sample listings name a specimen `image`.
    $photo = $listing['photo'] ?? null;
    if (! $photo && isset($listing['image'])) {
        $p = \App\Support\HomeContent::photos()[$listing['image']];
        $photo = ['src' => asset('images/specimens/'.$listing['image'].'.webp'), 'width' => $p['width'], 'height' => $p['height'], 'placeholder' => $p['placeholder']];
    }
@endphp

<article data-reveal {{ $attributes->class('relative flex flex-col rounded border border-border bg-card p-1 shadow-panel transition-[border-color,transform,box-shadow] duration-300 ease-out-expo hover:-translate-y-[3px] hover:border-link hover:shadow-[0_8px_20px_rgb(0_0_0/0.08)]') }}>
    <div class="relative aspect-[4/3] overflow-hidden rounded-[2px] bg-muted bg-cover bg-center" @if ($photo['placeholder'] ?? null) style="background-image:url({{ $photo['placeholder'] }})" @endif>
        @if ($photo)
            <img src="{{ $photo['src'] }}" loading="lazy" decoding="async" alt=""
                 width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" @class(['size-full object-cover', 'apx-lazy' => $photo['placeholder'] ?? null])>
        @endif
        <x-ui.badge :variant="$listing['variant']" class="absolute left-2 top-2">{{ $listing['kind'] }}</x-ui.badge>
    </div>
    <div class="flex flex-1 flex-col gap-1 px-2.5 pt-2.5 pb-2">
        <{{ $level }} class="text-[17px] font-bold [font-stretch:100%] tracking-normal"><a href="{{ route('marketplace.show', $listing['slug']) }}" class="text-foreground after:absolute after:inset-0">{{ $listing['title'] }}</a></{{ $level }}>
        <span class="text-sm text-muted-foreground">{{ __(':value district', ['value' => $listing['district']]) }}</span>
        <div class="mt-auto flex items-center justify-between gap-2 pt-2 text-sm">
            <b class="font-mono font-semibold">{{ $listing['price'] }}</b>
            @if ($listing['verified'] === true)
                <x-ui.badge variant="success">{{ __('KYC verified') }}</x-ui.badge>
            @elseif ($listing['verified'] === false)
                <x-ui.badge variant="outline">{{ __('Awaiting KYC') }}</x-ui.badge>
            @endif
        </div>
    </div>
</article>
