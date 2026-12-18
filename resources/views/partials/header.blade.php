@php
    $menus = [
        'Atlas' => ['match' => ['atlas.*', 'districts.*', 'prices', 'news', 'specimens'], 'items' => [
            ['All minerals', 'Every commodity, by group', route('atlas.index')],
            ['Districts', 'Where each mineral occurs', route('districts.index')],
            ['Prices', 'Indicative global prices', route('prices')],
            ['News', 'Mineral developments in the region', route('news')],
            ['Specimen catalogue', 'Photographs of each mineral', route('specimens')],
        ]],
        'Marketplace' => ['match' => ['marketplace.*', 'suppliers', 'mines.*'], 'items' => [
            ['All listings', 'Checked by our moderators', route('marketplace.index')],
            ['Ore and concentrate', null, route('marketplace.index', ['type' => 'ore'])],
            ['Tailings', null, route('marketplace.index', ['type' => 'tailings'])],
            ['Mines and claims', null, route('marketplace.index', ['type' => 'claim'])],
            ['Equipment', null, route('marketplace.index', ['type' => 'equipment'])],
            ['Equipment suppliers', 'Who sells and hires out equipment', route('suppliers')],
            ['Mines register', 'Mines listed with their owners\' consent', route('mines.index')],
        ]],
        // The P2P exchange (docs/09-p2p-exchange.md): order on an offer, agree terms in the order chat.
        'Exchange' => ['match' => ['exchange.*'], 'items' => [
            ['Buy', 'Offers you can order now', route('exchange.index')],
            ['Sell', 'Post an offer with your terms', route('exchange.sell')],
            ['Minerals', null, route('exchange.index', ['category' => 'ore'])],
            ['Tailings', null, route('exchange.index', ['category' => 'tailings'])],
            ['Equipment', null, route('exchange.index', ['category' => 'equipment'])],
            ['My trades', 'Your exchange orders and their chats', route('dashboard.orders')],
        ]],
    ];
    $links = [['Experts', route('experts'), 'experts'], ['Services', route('services.index'), 'services.*'], ['About', route('about'), 'about']];
@endphp

<header class="sticky top-0 z-40 border-b border-border bg-card transition-shadow duration-300"
        x-data="{ mobile: false, scrolled: false }"
        x-init="new IntersectionObserver(([e]) => scrolled = !e.isIntersecting).observe($refs.sentinel)"
        :class="scrolled && 'shadow-[0_2px_10px_rgb(0_0_0/0.08)]'"
        @keydown.escape.window="mobile = false">
    <span x-ref="sentinel" class="pointer-events-none absolute top-[120px] h-px w-px" aria-hidden="true"></span>
    <div class="mx-auto flex min-h-16 max-w-[1240px] items-center gap-5 px-[max(16px,3vw)]">
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2.5 text-xl font-extrabold tracking-[0.02em] text-foreground [font-stretch:125%] hover:no-underline" aria-label="{{ config('app.name') }} home">
            <x-apx.brand mark="size-[26px]" />
        </a>

        <nav aria-label="Main" class="contents">
            <ul class="hidden items-center gap-0.5 lg:flex" :class="mobile && '!flex absolute inset-x-0 top-16 flex-col !items-stretch border-b border-border bg-card px-[max(16px,3vw)] pb-3.5'">
                @foreach ($menus as $label => $menu)
                    @php $items = $menu['items']; $current = request()->routeIs(...$menu['match']); @endphp
                    <li class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                        <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false"
                                @class(['flex h-16 w-full items-center gap-1 px-3 font-medium text-foreground hover:text-link max-lg:h-12 max-lg:px-0', 'lg:shadow-[inset_0_-3px_0_var(--color-primary)]' => $current])>
                            {{ $label }}
                            <x-lucide-chevron-down class="size-3.5 transition-transform duration-300 ease-out-expo" ::class="open && 'rotate-180'" aria-hidden="true" />
                        </button>
                        <ul x-show="open" x-cloak
                            x-transition:enter="transition duration-200 ease-out-expo" x-transition:enter-start="opacity-0 -translate-y-1.5"
                            x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
                            class="z-50 min-w-60 rounded border border-border bg-card py-1.5 shadow-menu lg:absolute lg:left-0 lg:top-[calc(100%-6px)] max-lg:border-0 max-lg:shadow-none">
                            @foreach ($items as [$text, $sub, $href])
                                <li><a href="{{ $href }}" @click="open = false; mobile = false" class="block px-[18px] py-2 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                                    {{ $text }}
                                    @if ($sub)<small class="block text-[13px] text-muted-foreground">{{ $sub }}</small>@endif
                                </a></li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
                @foreach ($links as [$text, $href, $pattern])
                    @php $current = request()->routeIs($pattern); @endphp
                    <li><a href="{{ $href }}" @click="mobile = false" @if ($current) aria-current="page" @endif
                           @class(['flex h-16 items-center px-3 font-medium text-foreground hover:text-link hover:no-underline max-lg:h-12 max-lg:px-0', 'lg:shadow-[inset_0_-3px_0_var(--color-primary)]' => $current])>{{ $text }}</a></li>
                @endforeach
            </ul>
        </nav>

        <span class="flex-1"></span>
        {{-- FR-02: search entry on every page --}}
        <form method="get" action="{{ route('search') }}" role="search" aria-label="Search the site" class="relative hidden xl:block">
            <label for="h-search" class="sr-only">Search the site</label>
            <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <input id="h-search" type="search" name="q" maxlength="100" placeholder="Search" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                   class="h-10 w-48 rounded border border-input bg-card pr-3 pl-9 text-[15px] focus:w-64 focus:outline-2 focus:outline-ring motion-safe:transition-[width]">
        </form>
        <a href="{{ route('search') }}" class="inline-grid size-11 place-items-center rounded text-foreground hover:bg-card-head xl:hidden" aria-label="Search"><x-ui.icon name="search" class="size-5" /></a>
        <x-ui.button :href="route('book')" ping class="max-sm:hidden">Book a consultation</x-ui.button>
        <button type="button" class="inline-flex h-11 items-center rounded border border-border px-3 lg:hidden"
                @click="mobile = !mobile" :aria-expanded="mobile.toString()" aria-expanded="false">Menu</button>
    </div>
</header>
