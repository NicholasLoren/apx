@php
    use App\Support\HomeContent;

    $minerals = HomeContent::minerals();
    $copper = $minerals[0];
@endphp

<x-layouts::app>
    <x-slot:head>
        {{-- Wide screens show the specimen beside the heading, where it is the largest element; on phones it is below the text (T-04). --}}
        <link rel="preload" as="image" href="{{ asset('images/specimens/copper.webp') }}" media="(min-width: 1024px)" fetchpriority="high">
    </x-slot:head>

    <x-slot:beforeMain>
        <x-apx.ticker :items="HomeContent::ticker()" />
    </x-slot:beforeMain>

    {{-- Hero: search on the left, a real specimen on the right. --}}
    <section class="py-[clamp(28px,4vw,56px)]">
        <div class="mx-auto grid max-w-[1240px] items-center gap-[clamp(24px,4vw,56px)] px-[max(16px,3vw)] lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
            <div class="[&>*]:animate-rise [&>*:nth-child(2)]:[animation-delay:.08s] [&>*:nth-child(3)]:[animation-delay:.16s] [&>*:nth-child(4)]:[animation-delay:.24s] [&>*:nth-child(5)]:[animation-delay:.32s]">
                <h1 class="text-[clamp(34px,4.6vw,54px)] font-extrabold">{{ __('Uganda\'s minerals, priced, mapped and traded in the open.') }}</h1>
                <p class="mt-[18px] mb-[26px] max-w-[56ch] text-lg text-muted-foreground">
                    {{ __('Look up any commodity in the national inventory, check prices, buy or sell ore and equipment, and hire geologists and lawyers our team has checked.') }}
                </p>

                <x-apx.mineral-search :minerals="$minerals" />

                <p class="mt-3.5 flex flex-wrap gap-x-3.5 gap-y-2 text-[15px] text-muted-foreground">
                    {{ __('Popular:') }}
                    <a href="{{ route('atlas.show', 'copper') }}">{{ __('Copper in Kasese') }}</a>
                    <a href="{{ route('atlas.show', 'tin') }}">{{ __('Tin, Ntungamo') }}</a>
                    <a href="{{ route('atlas.show', 'lithium') }}">{{ __('Lithium exploration') }}</a>
                    <a href="{{ route('marketplace.index', ['type' => 'tailings']) }}">{{ __('Tailings for sale') }}</a>
                </p>

                <dl class="mt-[30px] grid grid-cols-3 rounded border border-border bg-card shadow-panel">
                    @foreach ([[33, 'commodities in the inventory'], [27, 'geothermal areas identified'], [230, 'Mt of phosphate stated at Sukulu']] as [$n, $label])
                        <div class="border-border-soft px-4 py-3.5 not-last:border-r">
                            <dt class="sr-only">{{ $label }}</dt>
                            <dd class="m-0 font-mono text-[clamp(21px,2.2vw,26px)] font-extrabold" data-count="{{ $n }}">{{ $n }}</dd>
                            <span class="text-sm text-muted-foreground" aria-hidden="true">{{ $label }}</span>
                        </div>
                    @endforeach
                </dl>
            </div>

            <x-apx.specimen-viewer
                image="copper" name="Native copper" :district="__('Kasese district')" :href="route('atlas.show', 'copper')"
                :facts="['Formula' => 'Cu', 'Hardness' => '2.5–3', 'Density' => '8.9 g/cm³', 'Stated resource' => '6.5 Mt @ 1.77%']"
                :price="HomeContent::price($copper['price'], $copper['unit'])" :change="$copper['change']" />
        </div>
    </section>

    <x-apx.section id="atlas" :title="__('Mineral atlas')" :intro="__('Where each commodity occurs, what has been stated about it, and what it trades for.')" class="!pt-0">
        <x-slot:actions><a href="{{ route('atlas.index') }}" class="font-semibold">{{ __('Open the atlas') }}</a></x-slot:actions>
        <x-apx.mineral-table :minerals="$minerals" :groups="HomeContent::mineralGroups()" />
    </x-apx.section>

    <section id="market" class="pt-2 pb-[clamp(24px,3.5vw,48px)]">
        <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div>
                <div class="mb-4">
                    <a href="{{ route('marketplace.index') }}" class="float-right mt-2 inline-block font-semibold">{{ __('All listings') }}</a>
                    <h2 data-reveal class="text-[clamp(24px,2.6vw,32px)] font-extrabold">{{ __('Latest in the marketplace') }}</h2>
                    <p class="mt-1.5 max-w-[64ch] text-muted-foreground">{{ __('Every listing is checked by our moderators before it goes live.') }}</p>
                </div>
                @php $latest = \App\Models\Listing::published()->with('type', 'district', 'media')->latest('published_at')->limit(6)->get(); @endphp
                <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4">
                    @foreach ($latest->isNotEmpty() ? $latest->map->card() : HomeContent::listings() as $listing)
                        <x-apx.listing-card :listing="$listing" />
                    @endforeach
                </div>
                @if ($latest->isEmpty()) <p class="mt-3 text-[13px] text-muted-foreground">{{ __('Sample listings until the first real listing is approved.') }}</p> @endif
            </div>

            <aside class="grid gap-6">
                <x-ui.card id="book" :title="__('Book a consultation')">
                    <livewire:consultations.request-form source="home" />
                </x-ui.card>

                @php $homeExperts = HomeContent::experts(4); @endphp
                <x-ui.card id="experts" :title="($homeExperts[0]['sample'] ?? true) ? __('Verified experts') : __('Experts')" flush>
                    <ul class="m-0 list-none p-0">
                        @foreach ($homeExperts as $i => $x)
                            <li class="relative flex items-center gap-3 border-b border-border-soft px-[15px] py-3 last:border-0 hover:bg-card-head">
                                <x-ui.avatar :name="$x['name']" :src="$x['photo']" class="size-10 flex-none text-sm" />
                                <span class="min-w-0 flex-1">
                                    @if ($x['url'])
                                        <a href="{{ $x['url'] }}" class="block font-bold text-foreground after:absolute after:inset-0 hover:no-underline">{{ $x['name'] }}</a>
                                    @else
                                        <b class="block">{{ $x['name'] }}</b>
                                    @endif
                                    <span class="text-sm text-muted-foreground">{{ $x['role'] }} · {{ $x['place'] }}</span>
                                </span>
                                @if ($x['sample']) <x-ui.badge variant="success">{{ __('Verified') }}</x-ui.badge> @endif
                            </li>
                        @endforeach
                    </ul>
                    <x-slot:footer><span class="flex w-full items-center justify-between gap-2 text-[13px] text-muted-foreground">{{ ($homeExperts[0]['sample'] ?? true) ? __('Sample profiles until the expert network opens.') : __('Profiles reviewed by our team.') }} <a href="{{ route('experts') }}" class="font-semibold">{{ __('All experts') }}</a></span></x-slot:footer>
                </x-ui.card>
            </aside>
        </div>
    </section>

    <x-apx.section id="services" :title="__('Services')" :intro="__('Book a single consultation, or hand us the whole project.')">
        <x-slot:actions><a href="{{ route('services.index') }}" class="font-semibold">{{ __('All services') }}</a></x-slot:actions>
        <div class="grid rounded border border-border bg-card shadow-panel md:grid-cols-2">
            @foreach (HomeContent::services() as $i => $s)
                <article data-reveal @class([
                    'flex gap-4 border-border-soft p-[22px]',
                    'md:border-r' => $i % 2 === 0,
                    'border-b' => $i < 3,
                    'md:border-b-0' => $i >= 2,
                ])>
                    <span class="grid size-12 flex-none place-items-center rounded border border-border bg-card-head text-primary">
                        <x-ui.icon :name="$s['icon']" class="size-6" />
                    </span>
                    <div>
                        <h3 class="text-[17px] font-bold [font-stretch:100%] tracking-normal">{{ $s['title'] }}</h3>
                        <p class="mt-1.5 mb-2.5 text-muted-foreground">{{ $s['text'] }}</p>
                        <a href="{{ $s['url'] }}">{{ __('Details and booking') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
    </x-apx.section>

    <x-apx.section id="specimens" :title="__('Specimen catalogue')" :intro="__('Real photographs of each mineral, with where it is found in Uganda.')" class="!pt-2">
        <x-slot:actions><a href="{{ route('specimens') }}" class="font-semibold">{{ __('Full catalogue') }}</a></x-slot:actions>
        <x-apx.specimen-gallery :specimens="HomeContent::specimens()" />
    </x-apx.section>

    <section class="border-y border-border bg-card">
        <div class="mx-auto flex max-w-[1240px] flex-wrap items-center justify-between gap-6 px-[max(16px,3vw)] py-7">
            <div>
                <h2 class="text-[clamp(22px,2.4vw,30px)] font-extrabold">{{ __('Have ore, tailings, a claim or equipment to sell?') }}</h2>
                <p class="mt-1.5 text-muted-foreground">{{ __('List it free. Our moderators check it, and verified buyers contact you here.') }}</p>
            </div>
            <x-ui.button href="{{ sign_up_url() }}" ping>{{ __('List for free') }}</x-ui.button>
        </div>
    </section>
</x-layouts::app>
