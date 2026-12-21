@php use App\Support\HomeContent; @endphp

<x-layouts::app :title="$district->name.' district'"
    :description="$district->name.__(' district, Uganda: minerals recorded here').($minerals ? ' ('.implode(', ', array_column($minerals, 'name')).')' : '').__(', counties and sub-counties, listings and experts.')">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Districts') => route('districts.index'), $district->name => null]" />
    </div>

    <x-apx.page-header :title="$district->name.' district'" class="!pt-5 !pb-6"
        :lead="$district->counties->count().' '.Str::plural('county', $district->counties->count()).', '.$district->counties->sum('sub_counties_count').' sub-counties'.($district->region ? ', '.$district->region->label().' region' : '').'.'" />

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="grid gap-6">
            <x-ui.card :title="__('Minerals recorded here')" flush>
                @forelse ($minerals as $m)
                    @php $stage = HomeContent::stage($m['stage']); @endphp
                    <a href="{{ route('atlas.show', $m['slug']) }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-border-soft px-[15px] py-3 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                        <b class="min-w-40">{{ $m['name'] }} <span class="ml-1 text-[13px] font-normal text-muted-foreground">{{ $m['formula'] }}</span></b>
                        <span class="flex-1 text-sm text-muted-foreground">{{ $m['resource'] }}</span>
                        <x-ui.badge :variant="$stage['variant']">{{ $stage['label'] }}</x-ui.badge>
                    </a>
                @empty
                    <p class="px-[15px] py-4 text-muted-foreground">{{ __('No minerals are recorded for :name in the inventory yet.', ['name' => $district->name]) }}</p>
                @endforelse
            </x-ui.card>

            <x-ui.card :title="__('Counties and sub-counties')" flush>
                @foreach ($district->counties as $county)
                    <details class="group border-b border-border-soft last:border-0">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-[15px] py-3 hover:bg-card-head">
                            <span class="font-semibold">{{ $county->name }}</span>
                            <span class="flex items-center gap-2 text-[13px] text-muted-foreground">
                                {{ __(':sub_counties_count sub-counties', ['sub_counties_count' => $county->sub_counties_count]) }}
                                <x-ui.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" />
                            </span>
                        </summary>
                        <ul class="grid gap-x-6 gap-y-1 px-[15px] pb-3 text-sm text-muted-foreground sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($county->subCounties as $sub)
                                <li>{{ $sub->name }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </x-ui.card>
        </div>

        <aside class="grid gap-6">
            <x-ui.card :title="__('Listings in :name', ['name' => $district->name])">
                @forelse ($listings as $l)
                    <p class="py-1"><a href="{{ route('marketplace.show', $l['slug']) }}">{{ $l['title'] }}</a> <span class="text-sm text-muted-foreground">· {{ $l['price'] }}</span></p>
                @empty
                    <p class="text-sm text-muted-foreground">{{ __('No listings here yet.') }}</p>
                @endforelse
                <x-slot:footer><a href="{{ route('marketplace.index') }}" class="text-sm">{{ __('Browse the marketplace') }}</a></x-slot:footer>
            </x-ui.card>

            <x-ui.card :title="__('Experts based here')">
                @forelse ($experts as $x)
                    <p class="py-1">@if ($x['url'])<a href="{{ $x['url'] }}" class="font-bold">{{ $x['name'] }}</a>@else<b>{{ $x['name'] }}</b>@endif <span class="text-sm text-muted-foreground">· {{ $x['role'] }}</span></p>
                @empty
                    <p class="text-sm text-muted-foreground">{{ __('We can send a checked geologist to :name.', ['name' => $district->name]) }}</p>
                @endforelse
                <x-slot:footer><x-ui.button :href="route('book', ['service' => 'geology'])" size="sm">{{ __('Book a site visit') }}</x-ui.button></x-slot:footer>
            </x-ui.card>

            <x-apx.sample-notice>{{ __('Counties and sub-counties are public administrative data. Minerals come from the atlas, which starts from the planning inventory. :value:value2.', ['value' => $sampleExperts ? __('Experts are sample content until the first profile is approved') : __('Experts are profiles our team reviewed'), 'value2' => $sampleListings ? __(', and listings are samples until the first one is approved') : '']) }}</x-apx.sample-notice>
        </aside>
    </div>
</x-layouts::app>
