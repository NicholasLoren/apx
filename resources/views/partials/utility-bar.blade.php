<section class="bg-bar text-[13px] text-bar-foreground" aria-label="{{ __('Local time, theme and account') }}">
    <div class="mx-auto flex min-h-9 max-w-[1240px] flex-wrap items-center gap-4 px-[max(16px,3vw)]">
        <span class="inline-flex items-center gap-2">
            <span class="apx-live-dot" aria-hidden="true"></span>
            {{ now(setting('formats.timezone'))->format('H:i') }} {{ App\Support\Format::zone() }}, {{ App\Support\Format::city() }}
        </span>
        <span class="hidden sm:inline">{{ __('33 commodities in the national inventory') }}</span>
        <span class="flex-1"></span>
        <button type="button" x-data="themeToggle" @click="toggle($event)"
                class="inline-flex h-7 items-center gap-1.5 rounded border border-white/25 px-2.5 text-white"
                :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" aria-label="{{ __('Switch colour theme') }}">
            <x-lucide-moon class="size-3.5" x-show="!dark" aria-hidden="true" />
            <x-lucide-sun class="size-3.5" x-show="dark" x-cloak aria-hidden="true" />
            <span x-text="dark ? @js(__('Light')) : @js(__('Dark'))">{{ __('Dark') }}</span>
        </button>
        {{-- FR-03: help for the page you are on, or the Help Center --}}
        <a href="{{ App\Support\Content\Help::url() }}" class="inline-flex items-center gap-1.5 text-white"><x-ui.icon name="circle-help" class="size-3.5" /> {{ __('Help') }}</a>
        @auth
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-white">{{ __('Dashboard') }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-white">{{ __('Log out') }}</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="inline-flex items-center text-white">{{ __('Log in') }}</a>
            @if (setting('general.registration_open')) <a href="{{ route('register') }}" class="inline-flex items-center text-white max-sm:hidden">{{ __('Create account') }}</a> @endif
        @endauth
    </div>
</section>
