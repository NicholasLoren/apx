@php
    use App\Support\HomeContent;

    $stage = HomeContent::stage($mineral['stage']);
    $groups = HomeContent::mineralGroups();
    $photo = $mineral['image'] ? HomeContent::photos()[$mineral['image']] : null;
    $photoUrl = $mineral['photo'] ?? ($photo ? asset('images/specimens/'.$mineral['image'].'.webp') : null);
    $up = ($mineral['change'] ?? 0) >= 0;
@endphp

<x-layouts::app :title="$mineral['name'].__(' in Uganda')"
    :description="$mineral['name'].__(' in Uganda: districts where it occurs (').$mineral['districts'].__('), stated resources, indicative price, listings and experts.')">
    @if ($photoUrl)
        <x-slot:head><meta property="og:image" content="{{ $photoUrl }}"></x-slot:head>
    @endif

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Atlas') => route('atlas.index'), $mineral['name'] => null]" />
    </div>

    <x-apx.page-header :title="$mineral['name']" class="!pt-5 !pb-6">
        <x-slot:actions>
            <span class="font-mono text-lg text-muted-foreground">{{ $mineral['formula'] }}</span>
            <x-ui.badge variant="outline">{{ $groups[$mineral['group']] }}</x-ui.badge>
            <x-ui.badge :variant="$stage['variant']">{{ $stage['label'] }}</x-ui.badge>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="grid gap-6">
            @if ($mineral['summary'])
                <x-ui.card :title="__('About :value in Uganda', ['value' => strtolower($mineral['name'])])">
                    <div class="max-w-[70ch] space-y-3 text-[15px] leading-relaxed">
                        @foreach (preg_split('/\R{2,}/', trim($mineral['summary'])) as $para)
                            <p>{{ $para }}</p>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Where it occurs')" :description="__('Districts where it has been recorded.')">
                <ul class="flex flex-wrap gap-2">
                    @forelse ($districts as $slug => $name)
                        <li>
                            <a href="{{ route('districts.show', $slug) }}" class="inline-flex h-9 items-center gap-1.5 rounded border border-border bg-card-head px-3 text-sm text-foreground hover:border-link hover:no-underline">
                                <x-ui.icon name="map-pin" class="size-3.5 text-muted-foreground" /> {{ $name }}
                            </a>
                        </li>
                    @empty
                        <li class="text-muted-foreground">{{ __('No district has been recorded yet.') }}</li>
                    @endforelse
                </ul>
            </x-ui.card>

            @if ($points)
                <x-apx.district-map :points="$points" :features="$features" :label="__('Map of Uganda with the districts where ').strtolower($mineral['name']).__(' is recorded')" />
            @endif

            <x-ui.card :title="__('Stated resource')">
                <p class="font-mono text-lg">{{ $mineral['resource'] }}</p>
                @if ($mineral['stage'] === 'exploration')
                    <p class="mt-2 text-muted-foreground">{{ __('No resource has been stated. Exploration is required before any tonnage can be given.') }}</p>
                @endif
                <x-slot:footer>
                    <span class="text-[13px] text-muted-foreground">{{ __('Source: :value', ['value' => $mineral['source'] ?: config('app.name').' planning inventory. A cited source (report, author, year) is required before launch (FR-21).']) }}</span>
                </x-slot:footer>
            </x-ui.card>

            <section aria-labelledby="listings-h">
                <div class="mb-3 flex items-end justify-between gap-3">
                    <h2 id="listings-h" class="text-2xl font-extrabold">{{ __(':value in the marketplace', ['value' => $mineral['name']]) }}</h2>
                    <a href="{{ route('marketplace.index') }}" class="text-sm">{{ __('All listings') }}</a>
                </div>
                @if ($listings)
                    <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4">
                        @foreach ($listings as $listing)
                            <x-apx.listing-card :listing="$listing" />
                        @endforeach
                    </div>
                @else
                    <div class="rounded border border-dashed border-border bg-card p-6 text-center">
                        <p class="font-semibold">{{ __('No :value listings yet.', ['value' => strtolower($mineral['name'])]) }}</p>
                        <p class="mt-1 text-sm text-muted-foreground">{{ __('Selling :value ore, tailings or a claim?', ['value' => strtolower($mineral['name'])]) }} <a href="{{ sign_up_url() }}">{{ __('List it for free') }}</a>.</p>
                    </div>
                @endif
            </section>
        </div>

        <aside class="grid gap-6">
            @if ($mineral['photo'])
                <figure class="m-0 rounded border border-border bg-card p-1 shadow-panel">
                    <div class="aspect-square overflow-hidden rounded-[2px] bg-muted">
                        <img src="{{ $mineral['photo'] }}" alt="{{ $mineral['name'] }}" class="size-full object-cover" fetchpriority="high">
                    </div>
                </figure>
            @elseif ($photo)
                <figure class="m-0 rounded border border-border bg-card p-1 shadow-panel">
                    <div class="aspect-square overflow-hidden rounded-[2px] bg-muted bg-cover bg-center" style="background-image:url({{ $photo['placeholder'] }})">
                        <img src="{{ asset('images/specimens/'.$mineral['image'].'.webp') }}" alt="{{ __(':value specimen', ['value' => $mineral['name']]) }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" class="apx-lazy size-full object-cover" fetchpriority="high">
                    </div>
                    <figcaption class="px-2.5 pt-2 pb-1.5 text-[13px] text-muted-foreground">
                        {{ __('Specimen photo: :value, :value2,', ['value' => $photo['author'] ?: __('Unknown'), 'value2' => $photo['license']]) }} <a href="{{ $photo['source'] }}" rel="noopener">{{ __('Wikimedia Commons') }}</a>
                    </figcaption>
                </figure>
            @endif

            @if ($mineral['model'] ?? null)
                <x-ui.card :title="__('3D model')">
                    <x-ui.model-viewer :src="$mineral['model']['url']" :label="$mineral['name']" :size="$mineral['model']['size']" :poster="$mineral['photo']" />
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Global price')">
                @if ($mineral['price'] !== null)
                    <p class="font-mono text-3xl font-semibold">{{ HomeContent::price($mineral['price'], $mineral['unit']) }}</p>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                        <x-apx.price-flag :m="$mineral" />
                        @if ($mineral['change'] !== null) <span><x-apx.change :value="$mineral['change']" /> <span class="text-muted-foreground">{{ __('over 30 days') }}</span></span> @endif
                    </p>
                    @if ($path = HomeContent::trend($mineral['history']))
                        <svg viewBox="0 0 110 30" class="mt-4 block h-16 w-full" preserveAspectRatio="none" role="img" aria-label="30-day trend, {{ $up ? 'up' : 'down' }}">
                            <path d="{{ $path }}" fill="none" stroke-width="1.4" vector-effect="non-scaling-stroke" class="{{ $up ? 'stroke-up' : 'stroke-down' }}" />
                        </svg>
                    @endif
                    <x-slot:footer><span class="text-[13px] text-muted-foreground">
                        {{ __(':value.:value2 Indicative only.', ['value' => HomeContent::priceNote($mineral), 'value2' => $mineral['priceStale'] ? __(' Last known price.') : '']) }}
                    </span></x-slot:footer>
                @else
                    <p class="text-muted-foreground">{{ __('No market feed for :value. Prices are agreed between buyer and seller.', ['value' => strtolower($mineral['name'])]) }}</p>
                @endif
            </x-ui.card>

            @if ($localPrices->isNotEmpty())
                <x-ui.card :title="__('Local buying prices')" :description="__('What buyers in Uganda reported paying. Not the global price: local prices depend on grade, quantity and the buyer.')">
                    <ul class="grid gap-3">
                        @foreach ($localPrices as $lp)
                            <li class="border-b border-border-soft pb-3 last:border-0 last:pb-0">
                                <p class="flex flex-wrap items-baseline justify-between gap-x-3">
                                    <span class="font-mono text-lg font-semibold">{{ $lp->shown() }}</span>
                                    <span class="text-sm text-muted-foreground">{{ $lp->recorded_on->apxDate() }}</span>
                                </p>
                                <p class="text-sm">{{ __('Local buying price, :location', ['location' => $lp->location()]) }}</p>
                                <p class="text-[13px] text-muted-foreground">{{ __('Source: :source', ['source' => $lp->source]) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            @if ($demand = $mineral['demand'])
                <x-ui.card :title="__('Reported global demand')">
                    <p class="font-mono text-2xl font-semibold">{{ App\Support\Format::number($demand['value'], strlen(rtrim(Illuminate\Support\Str::after(number_format($demand['value'], 3, '.', ''), '.'), '0'))) }} {{ $demand['unit'] }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ __('In :value, as reported by :value2. Not a live figure.', ['value' => $demand['year'], 'value2' => $demand['source']]) }}</p>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Work on :value', ['value' => strtolower($mineral['name'])])">
                @if ($experts)
                    <ul class="mb-4 grid gap-2">
                        @foreach ($experts as $x)
                            <li>@if ($x['url'])<a href="{{ $x['url'] }}" class="font-bold">{{ $x['name'] }}</a>@else<b>{{ $x['name'] }}</b>@endif <span class="text-sm text-muted-foreground">· {{ $x['role'] }}, {{ $x['place'] }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <p class="text-sm text-muted-foreground">{{ __('Geologists, metallurgists and lawyers our team has checked.') }}</p>
                <x-slot:footer>
                    <x-ui.button :href="route('book', ['service' => 'geology'])" size="sm">{{ __('Book a consultation') }}</x-ui.button>
                    <x-ui.button :href="route('experts')" size="sm" variant="ghost">{{ __('All experts') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </aside>
    </div>
</x-layouts::app>
