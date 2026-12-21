{{-- A Help Center article (FR-03, FR-122). --}}
<x-layouts::app :title="$page->title.__(' · Help')" :description="$page->summary">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Help Center') => route('help.index'), $page->title => null]" />
    </div>

    <x-apx.page-header :title="$page->title" :eyebrow="$page->sectionName()" :lead="$page->summary" class="!pt-5 !pb-6" />

    <div class="mx-auto grid max-w-[1240px] items-start gap-8 px-[max(16px,3vw)] pb-14 lg:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
        <article class="apx-prose">
            {!! $page->html() !!}
            <p class="!mt-10 text-[15px] text-muted-foreground">{{ __('Last updated :apx_date.', ['apx_date' => $page->published_at->apxDate()]) }}</p>
        </article>

        <aside class="grid gap-4">
            @if ($related->isNotEmpty())
                <x-ui.card :title="__('Related articles')" level="h2">
                    <ul class="grid gap-2">
                        @foreach ($related as $r)
                            <li><a href="{{ route('help.show', $r->slug) }}">{{ $r->title }}</a></li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
            <x-ui.card :title="__('Still need help?')" level="h2">
                <p class="text-[15px] text-muted-foreground">{{ __('Tell us what you are trying to do and a coordinator replies within one working day.') }}</p>
                <x-ui.button variant="default" size="sm" class="mt-3" :href="route('book')">{{ __('Contact us') }}</x-ui.button>
            </x-ui.card>
        </aside>
    </div>
</x-layouts::app>
