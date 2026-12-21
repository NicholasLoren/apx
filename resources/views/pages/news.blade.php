<x-layouts::app :title="__('Mineral news from Uganda and East Africa')"
    :description="__('Short summaries of mineral developments in Uganda and the region, each with its source, date and a link to the original report.')">
    <x-apx.page-header :title="__('Mineral news')" :eyebrow="__('Atlas')"
        :lead="__('Developments in Uganda and the region, summarised by our team. Each item links to the original report: read it there for the full story.')" />

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12">
        @if ($countries || $minerals)
            <form method="get" action="{{ route('news') }}" class="mb-5 flex flex-wrap items-end gap-3" x-data>
                <x-ui.field :label="__('Country')" for="news-country" class="w-full sm:w-56">
                    <x-ui.select id="news-country" name="country" x-on:change="$el.form.submit()">
                        <option value="">{{ __('All countries') }}</option>
                        @foreach ($countries as $value => $label) <option value="{{ $value }}" @selected($value === $country)>{{ $label }}</option> @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field :label="__('Mineral')" for="news-mineral" class="w-full sm:w-56">
                    <x-ui.select id="news-mineral" name="mineral" x-on:change="$el.form.submit()">
                        <option value="">{{ __('All minerals') }}</option>
                        @foreach ($minerals as $value => $label) <option value="{{ $value }}" @selected($value === $mineral)>{{ $label }}</option> @endforeach
                    </x-ui.select>
                </x-ui.field>
                <noscript><x-ui.button type="submit" variant="default">{{ __('Filter') }}</x-ui.button></noscript>
                @if ($country || $mineral)
                    <a href="{{ route('news') }}" class="pb-2.5 font-semibold">{{ __('Clear filters') }}</a>
                @endif
            </form>
        @endif

        @if ($items->isEmpty())
            <x-ui.empty icon="newspaper" :title="$country || $mineral ? __('No news matches these filters') : __('No news yet')">
                @if ($country || $mineral) <a href="{{ route('news') }}">{{ __('See all news') }}</a>. @else {{ __('Our team adds news as it happens.') }} @endif
            </x-ui.empty>
        @else
            <ul class="grid gap-4">
                @foreach ($items as $n)
                    <li>
                        <article class="rounded border border-border bg-card p-[22px] shadow-panel">
                            <p class="text-sm text-muted-foreground">
                                <time datetime="{{ $n->source_date->toDateString() }}">{{ $n->source_date->apxDate() }}</time> · {{ $n->countryName() }}
                            </p>
                            <h2 class="mt-1 text-xl font-bold [font-stretch:100%] tracking-normal">{{ $n->title }}</h2>
                            <p class="mt-2 max-w-[75ch]">{{ $n->summary }}</p>
                            @if ($n->claimed_by)
                                <p class="mt-2 text-sm"><span class="font-semibold">{{ __('Claim made by') }}</span> {{ __(':claimed_by. Not verified by APXTRACT.', ['claimed_by' => $n->claimed_by]) }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                                <a href="{{ $n->source_url }}" rel="noopener nofollow" target="_blank" class="inline-flex items-center gap-1 font-semibold">
                                    {{ __('Read it at :source_name', ['source_name' => $n->source_name]) }} <x-ui.icon name="external-link" class="size-3.5" /><span class="sr-only">{{ __('(opens in a new tab)') }}</span>
                                </a>
                                @foreach ($n->minerals as $m)
                                    <a href="{{ route('atlas.show', $m->slug) }}"><x-ui.badge variant="outline">{{ $m->name }}</x-ui.badge></a>
                                @endforeach
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            @if ($items->hasPages())
                <nav aria-label="{{ __('News pages') }}" class="mt-6 flex items-center justify-between gap-3 text-[15px]">
                    @if ($items->onFirstPage()) <span></span> @else <a href="{{ $items->previousPageUrl() }}" rel="prev" class="font-semibold">{{ __('Newer') }}</a> @endif
                    <span class="text-muted-foreground">{{ __('Page :current_page of :last_page', ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage()]) }}</span>
                    @if ($items->hasMorePages()) <a href="{{ $items->nextPageUrl() }}" rel="next" class="font-semibold">{{ __('Older') }}</a> @else <span></span> @endif
                </nav>
            @endif
        @endif
    </div>
</x-layouts::app>
