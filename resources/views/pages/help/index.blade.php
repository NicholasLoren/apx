{{-- Help Center (FR-03): published articles by topic, from Dashboard → Pages. --}}
<x-layouts::app :title="__('Help Center')"
    :description="__('How APXTRACT works: accounts, buying, orders on the exchange, listing and selling, experts and hiring, identity checks and payments.')">
    <x-apx.page-header :title="__('Help Center')" :eyebrow="__('Support')"
        :lead="__('How APXTRACT works, step by step. Look for the help icon on any page to open the article for it. Can\'t find what you need? Ask us through the consultation form.')">
        <x-slot:actions><x-ui.button variant="default" :href="route('book')">{{ __('Contact us') }}</x-ui.button></x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] gap-4 px-[max(16px,3vw)] pb-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <a href="{{ route('help.show', 'how-apxtract-works') }}" class="flex items-center gap-4 rounded border border-border bg-card p-[15px] text-foreground shadow-panel hover:border-link hover:no-underline">
            <x-ui.icon name="compass" class="size-8 flex-none text-link" />
            <span><b class="block text-lg">{{ __('Start here: how APXTRACT works') }}</b><span class="text-[15px] text-muted-foreground">{{ __('A short tour of the atlas, marketplace, orders, experts, services and your dashboard.') }}</span></span>
        </a>
        <form method="get" action="{{ route('search') }}" role="search" aria-label="{{ __('Search help') }}" class="grid content-center gap-2 rounded border border-border bg-card p-[15px] shadow-panel">
            <label for="help-q" class="font-semibold">{{ __('Search help') }}</label>
            <input type="hidden" name="type" value="help">
            <div class="flex gap-2">
                <x-ui.input id="help-q" type="search" name="q" maxlength="100" :placeholder="__('e.g. pay a seller, dispute, verify')" class="flex-1" />
                <x-ui.button type="submit">{{ __('Search') }}</x-ui.button>
            </div>
        </form>
    </div>

    <div class="mx-auto grid max-w-[1240px] gap-6 px-[max(16px,3vw)] pb-14 md:grid-cols-2">
        @forelse ($sections as $section => $articles)
            <x-ui.card :title="isset(App\Models\Page::SECTIONS[$section]) ? __(App\Models\Page::SECTIONS[$section]) : __('More help')">
                <ul class="grid gap-4">
                    @foreach ($articles as $article)
                        <li>
                            <a href="{{ route('help.show', $article->slug) }}" class="font-semibold">{{ $article->title }}</a>
                            <p class="mt-0.5 text-[15px] text-muted-foreground">{{ $article->summary }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @empty
            <x-ui.empty icon="life-buoy" :title="__('No articles yet')" class="md:col-span-2">{{ __('Ask us anything through the') }} <a href="{{ route('book') }}">{{ __('consultation form') }}</a>.</x-ui.empty>
        @endforelse
    </div>
</x-layouts::app>
