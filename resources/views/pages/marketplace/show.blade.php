@php $photo = \App\Support\HomeContent::photos()[$listing['image']]; @endphp

<x-layouts::app :title="$listing['title'].', '.$listing['district']"
    :description="$listing['kind'].__(' listing in ').$listing['district'].__(' district, Uganda: ').$listing['title'].'. '.$listing['price'].'.'">
    <x-slot:head><meta property="og:image" content="{{ asset('images/specimens/'.$listing['image'].'.webp') }}"></x-slot:head>

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Marketplace') => route('marketplace.index'), $listing['kind'] => route('marketplace.index', ['type' => $listing['type']]), $listing['title'] => null]" />
    </div>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pt-5 pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            <div class="rounded border border-border bg-card p-1 shadow-panel">
                <div class="aspect-[4/3] overflow-hidden rounded-[2px] bg-muted bg-cover bg-center" style="background-image:url({{ $photo['placeholder'] }})">
                    <img src="{{ asset('images/specimens/'.$listing['image'].'.webp') }}" alt="{{ $listing['title'] }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" class="apx-lazy size-full object-cover" fetchpriority="high">
                </div>
            </div>

            <x-ui.card :title="__('About this listing')">
                <p class="text-muted-foreground">
                    {{ __('The seller\'s description, grade and tonnage, licence references, photos, video and reports appear here once the marketplace opens. Reports marked sensitive are shown only after you sign in and accept the seller\'s terms.') }}
                </p>
            </x-ui.card>
        </div>

        <aside class="grid gap-6 lg:sticky lg:top-24">
            <div>
                <x-ui.badge :variant="$listing['variant']">{{ $listing['kind'] }}</x-ui.badge>
                <h1 class="mt-3 text-3xl font-extrabold sm:text-4xl">{{ $listing['title'] }}</h1>
                <p class="mt-3 font-mono text-2xl font-semibold">{{ $listing['price'] }}</p>
            </div>

            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 rounded border border-border bg-card p-[15px] text-[15px] shadow-panel">
                <dt class="text-muted-foreground">{{ __('Mineral') }}</dt>
                <dd>@if ($mineral)<a href="{{ route('atlas.show', $mineral['slug']) }}">{{ $mineral['name'] }}</a>@endif</dd>
                <dt class="text-muted-foreground">{{ __('District') }}</dt>
                <dd>{{ $listing['district'] }}</dd>
                <dt class="text-muted-foreground">{{ __('Seller') }}</dt>
                <dd>
                    @if ($listing['verified'])
                        <x-ui.badge variant="success"><x-ui.icon name="shield-check" /> {{ __('KYC verified') }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="outline">{{ __('Awaiting KYC') }}</x-ui.badge>
                    @endif
                </dd>
            </dl>

            <x-ui.card :title="__('Contact the seller')">
                <p class="text-sm text-muted-foreground">{{ __('Enquiries open with the marketplace. Until then our team can put you in touch and check the material for you.') }}</p>
                <x-slot:footer>
                    <x-ui.button :href="route('book', ['service' => 'geology'])"><x-ui.icon name="message-square" /> {{ __('Ask our team') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>

            <x-apx.sample-notice>{{ __('Sample listing until the marketplace opens (P3).') }}</x-apx.sample-notice>
        </aside>
    </div>

    @if ($related)
        <x-apx.section :title="__('More :value', ['value' => strtolower($listing['kind'])])" class="!pt-0">
            <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4">
                @foreach ($related as $l)
                    <x-apx.listing-card :listing="$l" />
                @endforeach
            </div>
        </x-apx.section>
    @endif
</x-layouts::app>
