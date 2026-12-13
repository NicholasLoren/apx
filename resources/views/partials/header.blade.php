<header class="border-b border-border bg-background/95 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 font-display text-lg font-bold tracking-tight">
            <span class="inline-block size-6 rotate-45 rounded-sm bg-primary" aria-hidden="true"></span>
            APXTRACT
        </a>

        {{-- Module links are added as each phase ships (atlas in P2, marketplace in P3, experts in P4). --}}
        <nav aria-label="Account" class="flex items-center gap-2">
            @auth
                <x-ui.button href="{{ route('account') }}" variant="ghost" size="sm">Account</x-ui.button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="outline" size="sm">Log out</x-ui.button>
                </form>
            @else
                <x-ui.button href="{{ route('login') }}" variant="ghost" size="sm">Log in</x-ui.button>
                <x-ui.button href="{{ route('register') }}" size="sm">Create account</x-ui.button>
            @endauth
        </nav>
    </div>
</header>
