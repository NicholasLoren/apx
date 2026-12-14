{{-- APX · Listing card (Bootstrap "thumbnail"). Photo lazy-loads over a blurred placeholder. --}}
@props(['listing', 'level' => 'h3'])

@php $photo = \App\Support\HomeContent::photos()[$listing['image']]; @endphp

<article data-reveal {{ $attributes->class('relative flex flex-col rounded border border-border bg-card p-1 shadow-panel transition-[border-color,transform,box-shadow] duration-300 ease-out-expo hover:-translate-y-[3px] hover:border-link hover:shadow-[0_8px_20px_rgb(0_0_0/0.08)]') }}>
    <div class="relative aspect-[4/3] overflow-hidden rounded-[2px] bg-muted bg-cover bg-center" style="background-image:url({{ $photo['placeholder'] }})">
        <img src="{{ asset('images/specimens/'.$listing['image'].'.webp') }}" loading="lazy" decoding="async" alt=""
             width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" class="apx-lazy size-full object-cover">
        <x-ui.badge :variant="$listing['variant']" class="absolute left-2 top-2">{{ $listing['kind'] }}</x-ui.badge>
    </div>
    <div class="flex flex-1 flex-col gap-1 px-2.5 pt-2.5 pb-2">
        <{{ $level }} class="text-[17px] font-bold [font-stretch:100%] tracking-normal"><a href="{{ route('marketplace.show', $listing['slug']) }}" class="text-foreground after:absolute after:inset-0">{{ $listing['title'] }}</a></{{ $level }}>
        <span class="text-sm text-muted-foreground">{{ $listing['district'] }} district</span>
        <div class="mt-auto flex items-center justify-between gap-2 pt-2 text-sm">
            <b class="font-mono font-semibold">{{ $listing['price'] }}</b>
            @if ($listing['verified'])
                <x-ui.badge variant="success">KYC verified</x-ui.badge>
            @else
                <x-ui.badge variant="outline">Awaiting KYC</x-ui.badge>
            @endif
        </div>
    </div>
</article>
