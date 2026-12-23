@php
    use App\Enums\ListingStatus;
    $images = $listing->getMedia('images');
    $cover = $images->first();
    $video = $listing->getFirstMedia('video');
    $model = $listing->getFirstMedia('model');
    $docs = $listing->getMedia('documents');
    $place = $listing->district?->name;
@endphp

<x-layouts::app :title="$listing->title.($place ? ', '.$place : '')" :noindex="$preview"
    :description="$listing->type->name.' listing'.($place ? ' in '.$place.' district' : '').__(', Uganda: ').$listing->title.'. '.$listing->priceLabel().'.'">
    @if ($cover) <x-slot:head><meta property="og:image" content="{{ $cover->getFullUrl('large') }}"></x-slot:head> @endif

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Marketplace') => route('marketplace.index'), $listing->type->name => route('marketplace.index', ['type' => $listing->type->slug]), $listing->title => null]" />
        @if ($preview)
            <x-ui.alert variant="warning" class="mt-4" :title="__('Preview: not public')">{{ __('This listing is :value. Only the seller and staff can see this page.', ['value' => strtolower($listing->status->label())]) }}</x-ui.alert>
        @endif
        @if (session('status')) <x-ui.alert variant="success" class="mt-4">{{ session('status') }}</x-ui.alert> @endif
    </div>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pt-5 pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            @if ($cover)
                <div class="rounded border border-border bg-card p-1 shadow-panel" x-data="{ i: 0, srcs: @js($images->map(fn ($m) => $m->getUrl('large'))->values()) }">
                    <div class="aspect-[4/3] overflow-hidden rounded-[2px] bg-muted">
                        <img :src="srcs[i]" src="{{ $cover->getUrl('large') }}" alt="{{ $listing->title }}" class="size-full object-cover" fetchpriority="high">
                    </div>
                    @if ($images->count() > 1)
                        <ul class="mt-1 grid grid-cols-[repeat(auto-fill,minmax(84px,1fr))] gap-1" aria-label="{{ __('Photos') }}">
                            @foreach ($images as $img)
                                <li><button type="button" @click="i = {{ $loop->index }}" :aria-pressed="i === {{ $loop->index }}" class="block w-full cursor-pointer overflow-hidden rounded-[2px] outline-offset-1 aria-pressed:outline-2 aria-pressed:outline-link">
                                    <img src="{{ $img->getUrl('card') }}" alt="{{ __('Photo :iteration', ['iteration' => $loop->iteration]) }}" class="aspect-[4/3] w-full object-cover" loading="lazy"></button></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <x-ui.card :title="__('About this listing')">
                <p class="max-w-[72ch] text-[15px] leading-relaxed whitespace-pre-line">{{ $listing->body }}</p>
            </x-ui.card>

            @if ($model)
                <x-ui.card :title="__('3D model')">
                    <x-ui.model-viewer :src="$model->getUrl()" :label="$listing->title" :size="$model->human_readable_size" :poster="$cover?->getUrl('large')" />
                </x-ui.card>
            @endif

            @if ($video)
                <x-ui.card :title="__('Video')">
                    <video src="{{ $video->getUrl() }}" controls preload="none" class="aspect-video w-full rounded-[2px] bg-black"></video>
                </x-ui.card>
            @endif

            @if ($docs->isNotEmpty())
                <x-ui.card :title="__('Reports')" flush>
                    <ul class="divide-y divide-border-soft">
                        @foreach ($docs as $doc)
                            <li class="flex flex-wrap items-center gap-3 px-[15px] py-3">
                                <x-ui.icon name="file-text" class="size-5 text-muted-foreground" />
                                <a href="{{ route('listings.document', [$listing->slug, $doc->uuid]) }}" class="font-semibold" @unless ($doc->getCustomProperty('sensitive')) download @endunless>{{ $doc->name }}</a>
                                <span class="text-sm text-muted-foreground">{{ __('PDF, :human_readable_size', ['human_readable_size' => $doc->human_readable_size]) }}</span>
                                @if ($doc->getCustomProperty('sensitive')) <x-ui.badge variant="outline" class="ml-auto"><x-ui.icon name="lock" /> {{ __('Sign in and accept terms') }}</x-ui.badge> @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </div>

        <aside class="grid gap-6 lg:sticky lg:top-24">
            <div>
                <p class="flex flex-wrap gap-1.5">
                    <x-ui.badge :variant="$listing->variant()">{{ $listing->type->name }}</x-ui.badge>
                    @foreach ($listing->intents() as $i) <x-ui.badge variant="outline">{{ $i->label() }}</x-ui.badge> @endforeach
                </p>
                <h1 class="mt-3 text-3xl font-extrabold sm:text-4xl">{{ $listing->title }}</h1>
                <p class="mt-3 font-mono text-2xl font-semibold">{{ $listing->priceLabel() }}</p>
                @unless ($preview) <div class="mt-3"><livewire:exchange.save-offer :listing="$listing" /></div> @endunless
            </div>

            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 rounded border border-border bg-card p-[15px] text-[15px] shadow-panel">
                @if ($listing->minerals->isNotEmpty())
                    <dt class="text-muted-foreground">{{ Str::plural('Mineral', $listing->minerals->count()) }}</dt>
                    <dd>@foreach ($listing->minerals as $m)<a href="{{ route('atlas.show', $m->slug) }}">{{ $m->name }}</a>@unless ($loop->last), @endunless @endforeach</dd>
                @endif
                <dt class="text-muted-foreground">{{ __('District') }}</dt>
                <dd>@if ($listing->district) <a href="{{ route('districts.show', $listing->district->slug) }}">{{ $place }}</a> @else {{ __('Not given') }} @endif</dd>
                @foreach ($listing->details() as $d) <dt class="text-muted-foreground">{{ $d['label'] }}</dt><dd>{{ $d['value'] }}</dd> @endforeach
                <dt class="text-muted-foreground">{{ __('Listed') }}</dt>
                <dd>{{ ($listing->published_at ?? $listing->created_at)->apxDate() }}</dd>
            </dl>
            @if (in_array($listing->type?->slug, ['mine', 'claim-or-property'], true))
                {{-- FR-25: licence status is checked on the official register, never stated by us --}}
                <x-apx.cadastre-link class="rounded border border-border bg-card p-[15px] shadow-panel" />
            @endif

            @if ($listing->mine?->isPublic())
                <p class="text-[15px]"><x-ui.icon name="pickaxe" class="size-4 text-muted-foreground" /> {{ __('From') }} <a href="{{ route('mines.show', $listing->mine) }}">{{ $listing->mine->name }}</a>{{ __(', in the mines register') }}</p>
            @endif

            <x-ui.card :title="__('Checks on this listing')">
                @include('partials.listing-checks', ['rows' => App\Support\Marketplace\Vetting::summary($listing)])
            </x-ui.card>

            @if ($listing->isOrderableType() && $listing->payment_methods)
                @php [$min, $max] = $listing->orderLimits(); @endphp
                <x-ui.card :title="__('Trading terms')">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 text-[15px]">
                        <dt class="text-muted-foreground">{{ __('Price') }}</dt>
                        <dd>{{ $listing->priceLabel() }}@if ($listing->negotiable) <x-ui.badge variant="outline" class="ml-1">{{ __('Negotiable') }}</x-ui.badge>@endif</dd>
                        @if ($listing->quantity !== null)
                            <dt class="text-muted-foreground">{{ __('Available') }}</dt><dd>{{ $listing->quantityLabel($listing->quantity) }}</dd>
                        @endif
                        @if ($min > 0 || $max !== null)
                            <dt class="text-muted-foreground">{{ __('Order') }}</dt>
                            <dd>{{ $min > 0 ? $listing->quantityLabel($min) : __('Any amount') }}{{ $max !== null ? ' to '.$listing->quantityLabel($max) : __(' or more') }}</dd>
                        @endif
                        <dt class="text-muted-foreground">{{ __('Payment') }}</dt><dd>{{ implode(', ', $listing->paymentMethodNames()) }}</dd>
                        @if ($listing->fulfilment)
                            <dt class="text-muted-foreground">{{ __('Handover') }}</dt>
                            <dd>{{ collect($listing->fulfilment)->map(fn ($f) => __(App\Models\Listing::FULFILMENT[$f]) ?? null)->filter()->implode(', ') }}</dd>
                        @endif
                    </dl>
                    @if ($listing->fulfilment_note) <p class="mt-3 text-sm text-muted-foreground whitespace-pre-line">{{ $listing->fulfilment_note }}</p> @endif
                    @if ($listing->paused_at) <x-ui.alert variant="warning" class="mt-3">{{ __('The seller has paused new orders for now. You can still send an enquiry.') }}</x-ui.alert> @endif
                    <x-slot:footer><span class="text-[13px] text-muted-foreground">{{ __('Buyers pay the seller by bank transfer or card and record it on the order. :value does not hold the money.', ['value' => config('app.name')]) }}</span></x-slot:footer>
                </x-ui.card>
            @endif

            @if (! $preview && $listing->isOrderableType() && $listing->payment_methods)
                <x-ui.card :title="__('Order')" id="order">
                    <livewire:exchange.start-order :listing="$listing" />
                    <x-ui.help-link slug="exchange-orders" class="mt-3">{{ __('How ordering works') }}</x-ui.help-link>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Contact the seller')">
                @if ($preview)
                    <p class="text-sm text-muted-foreground">{{ __('Enquiries open once the listing is approved.') }}</p>
                @elseif (auth()->id() === $listing->owner_id)
                    <p class="text-sm text-muted-foreground">{{ __('This is your listing. Enquiries arrive by email and on') }} <a href="{{ route('dashboard.listings.show', $listing) }}">{{ __('the listing\'s page in your dashboard') }}</a>.</p>
                @else
                    <livewire:marketplace.enquire :listing="$listing" />
                @endif
            </x-ui.card>
        </aside>
    </div>

    @if ($related->isNotEmpty())
        <x-apx.section :title="__('More :value', ['value' => Str::lower(Str::plural($listing->type->name))])" class="!pt-0">
            <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4">
                @foreach ($related as $l) <x-apx.listing-card :listing="$l->card()" /> @endforeach
            </div>
        </x-apx.section>
    @endif
</x-layouts::app>
