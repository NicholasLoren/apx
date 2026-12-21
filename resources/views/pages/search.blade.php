@php
    $q = $result['query'];
    $counts = collect(($all ?? $result)['groups'])->map(fn ($rows) => count($rows));
    $icons = ['minerals' => 'gem', 'services' => 'briefcase', 'listings' => 'package', 'experts' => 'users', 'districts' => 'map-pin', 'help' => 'circle-help'];
@endphp
<x-layouts::app :title="$q !== '' ? 'Search: '.$q : __('Search')" :description="__('Search minerals, services, listings, experts, districts and Help.')" :noindex="true">
    <x-apx.page-header :title="__('Search')" eyebrow="{{ config('app.name') }}" />

    <div class="mx-auto grid max-w-[1240px] gap-5 px-[max(16px,3vw)] pb-12">
        <form method="get" action="{{ route('search') }}" role="search" aria-label="{{ __('Search again') }}" class="flex max-w-2xl gap-2">
            <label for="s-q" class="sr-only">{{ __('Search') }}</label>
            <x-ui.input id="s-q" type="search" name="q" :value="$q" maxlength="100" :placeholder="__('Copper, coltan, Kasese, geologist…')" autofocus />
            @if ($type) <input type="hidden" name="type" value="{{ $type }}"> @endif
            <x-ui.button type="submit"><x-ui.icon name="search" /> {{ __('Search') }}</x-ui.button>
        </form>

        @if ($q !== '' && mb_strlen($q) >= 2)
            <nav aria-label="{{ __('Result types') }}" class="flex flex-wrap gap-2">
                <a href="{{ route('search', ['q' => $q]) }}" @if (! $type) aria-current="page" @endif
                   class="inline-flex items-center gap-1 rounded-full border border-border px-3 py-1.5 text-sm font-semibold text-foreground hover:no-underline aria-[current=page]:border-link aria-[current=page]:bg-link/10">{{ __('All') }} <span class="font-mono text-xs">{{ $counts->sum() }}</span></a>
                @foreach (array_map('__', App\Support\Search\SiteSearch::TYPES) as $key => $label)
                    @if ($counts->get($key) || $type === $key)
                        <a href="{{ route('search', ['q' => $q, 'type' => $key]) }}" @if ($type === $key) aria-current="page" @endif
                           class="inline-flex items-center gap-1 rounded-full border border-border px-3 py-1.5 text-sm font-semibold text-foreground hover:no-underline aria-[current=page]:border-link aria-[current=page]:bg-link/10">{{ $label }} <span class="font-mono text-xs">{{ $counts->get($key, 0) }}</span></a>
                    @endif
                @endforeach
            </nav>

            @if ($result['corrected'])
                <p class="text-[15px]">{{ __('Also showing results for') }} <b>{{ $result['corrected'] }}</b>.</p>
            @endif

            @forelse ($result['groups'] as $key => $rows)
                <section aria-labelledby="g-{{ $key }}">
                    <h2 id="g-{{ $key }}" class="mb-2 flex items-center gap-2 text-lg font-bold"><x-ui.icon :name="$icons[$key]" class="size-5 text-muted-foreground" /> {{ __(App\Support\Search\SiteSearch::TYPES[$key]) }}</h2>
                    <ul class="overflow-hidden rounded border border-border bg-card shadow-panel">
                        @foreach ($rows as $r)
                            <li class="border-b border-border-soft last:border-0">
                                <a href="{{ $r['url'] }}" class="block px-[15px] py-3 text-foreground hover:bg-card-head hover:no-underline">
                                    <b class="block">{{ $r['title'] }}</b>
                                    @if ($r['meta']) <span class="block text-sm text-muted-foreground">{{ $r['meta'] }}</span> @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if (! $type && count($rows) >= 8)
                        <a href="{{ route('search', ['q' => $q, 'type' => $key]) }}" class="mt-2 inline-block text-sm font-semibold">{{ __('More :value', ['value' => strtolower(__(App\Support\Search\SiteSearch::TYPES[$key]))]) }}</a>
                    @endif
                </section>
            @empty
                <x-ui.empty icon="search" :title="__('Nothing found for “:q”', ['q' => $q])">
                    {{ __('Try a mineral (copper, gold, coltan), a district (Kasese, Mubende) or a kind of expert. Or') }} <a href="{{ route('book') }}">{{ __('book a consultation') }}</a> {{ __('and tell us what you need.') }}
                </x-ui.empty>
            @endforelse
        @else
            <p class="text-muted-foreground">{{ __('Search minerals, services, marketplace listings, experts, districts and Help.') }}</p>
        @endif
    </div>
</x-layouts::app>
