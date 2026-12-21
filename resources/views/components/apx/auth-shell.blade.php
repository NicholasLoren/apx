{{--
    APX · Auth shell: the focused split screen used by every sign-in screen.
    It fits one window: no page scroll. The specimen image takes whatever height
    is left; on short windows (`short:`) spacing tightens and optional copy hides.
    If a window is shorter still, only the form column scrolls.

    Left (desktop): a real specimen on a dark stand with its atlas label, a
    different one per screen. The photos are small originals, so they are framed
    at their own size rather than stretched.

    Props: title, lead, specimen (mineral slug), switch (['New to APXTRACT?', 'Create an account', url]).
    Slots: default (the form), stand (optional text under the label; hidden on short windows).
--}}
@props(['title', 'lead' => null, 'specimen' => 'copper', 'switch' => null])

@php
    use App\Support\HomeContent;

    // The chosen specimen, or the first atlas mineral with a built-in photo if it was hidden or lost its photo.
    $mineral = HomeContent::mineral($specimen);
    if (! ($mineral['image'] ?? null)) {
        $mineral = collect(HomeContent::minerals())->first(fn ($m) => $m['image']);
    }
    $photo = $mineral ? HomeContent::photos()[$mineral['image']] : null;
    $socialError = $errors->first('social');
    $pad = 'px-[clamp(32px,4vw,56px)]';
@endphp

<x-layouts::app :title="$title" noindex bare>
    <div class="grid h-dvh overflow-hidden lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        <aside class="hidden min-h-0 flex-col bg-bar text-bar-foreground lg:flex" aria-label="{{ __('Specimen from the atlas') }}">
            <a href="{{ route('home') }}" class="{{ $pad }} mt-8 flex w-fit items-center gap-2.5 text-xl font-extrabold tracking-[0.02em] text-white [font-stretch:125%] hover:no-underline short:mt-6">
                <x-apx.brand mark="size-[26px]" on-dark />
            </a>

            @if ($mineral)
            <figure class="{{ $pad }} mx-auto flex min-h-0 w-full max-w-[520px] flex-1 flex-col justify-center py-8 short:py-5">
                <div class="flex min-h-0 animate-rise justify-center">
                    <div class="flex min-h-0 rounded border border-white/10 bg-black p-2 shadow-[0_24px_60px_rgb(0_0_0/0.45)]">
                        <img src="{{ asset('images/specimens/'.$mineral['image'].'.webp') }}" alt="{{ __(':value specimen', ['value' => $mineral['name']]) }}"
                             width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" fetchpriority="high"
                             style="background-image:url({{ $photo['placeholder'] }}); max-height: min(100%, {{ $photo['height'] }}px)"
                             class="block max-h-full min-h-0 w-auto max-w-full rounded-[2px] bg-cover bg-center object-contain">
                    </div>
                </div>
                <figcaption class="mt-5 flex-none animate-rise border-t border-white/15 pt-4 [animation-delay:.12s]">
                    <p class="flex items-baseline gap-3">
                        <a href="{{ route('atlas.show', $mineral['slug']) }}" class="text-2xl font-extrabold text-white [font-stretch:112%] hover:underline">{{ $mineral['name'] }}</a>
                        <span class="font-mono text-zinc-400">{{ $mineral['formula'] }}</span>
                    </p>
                    <dl class="mt-2.5 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-sm">
                        <dt class="text-zinc-400">{{ __('Found in') }}</dt>
                        <dd class="text-zinc-200">{{ $mineral['districts'] }}</dd>
                        <dt class="text-zinc-400">{{ __('Stated resource') }}</dt>
                        <dd class="text-zinc-200">{{ $mineral['resource'] }}</dd>
                    </dl>
                    @isset($stand)
                        <div class="mt-5 text-[15px] text-zinc-300 short:hidden">{{ $stand }}</div>
                    @endisset
                </figcaption>
            </figure>

            <p class="{{ $pad }} mb-6 flex-none text-xs text-zinc-400 short:mb-4">
                {{ __('Photo: :value, :value2,', ['value' => $photo['author'] ?: __('Unknown'), 'value2' => $photo['license']]) }} <a href="{{ $photo['source'] }}" rel="noopener" class="text-zinc-300">{{ __('Wikimedia Commons') }}</a>
            </p>
            @else
                <div class="flex-1"></div>
            @endif
        </aside>

        <div class="flex min-h-0 flex-col overflow-y-auto bg-card">
            <div class="flex min-h-16 flex-none items-center gap-4 px-[max(20px,5vw)] pt-2">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-[0.02em] text-foreground [font-stretch:125%] hover:no-underline lg:hidden">
                    <x-apx.brand mark="size-6" />
                </a>
                <span class="flex-1"></span>
                @if ($switch)
                    <p class="text-sm text-muted-foreground">
                        <span class="max-sm:hidden">{{ $switch[0] }}</span>
                        <a href="{{ $switch[2] }}" class="ml-1 font-semibold">{{ $switch[1] }}</a>
                    </p>
                @endif
            </div>

            <div class="flex flex-1 items-center px-[max(20px,5vw)] py-6 short:py-3">
                <div class="mx-auto w-full max-w-[420px]">
                    <h1 class="text-[clamp(28px,2.6vw,36px)] font-extrabold">{{ $title }}</h1>
                    @if ($lead)
                        <p class="mt-2 text-[16px] text-muted-foreground short:max-lg:hidden">{{ $lead }}</p>
                    @endif

                    @if ($socialError)
                        <x-ui.alert variant="danger" class="mt-5" role="alert">{{ $socialError }}</x-ui.alert>
                    @endif

                    <div class="mt-6 short:mt-5">
                        {{ $slot }}
                    </div>
                </div>
            </div>

            <div class="flex flex-none items-center gap-x-5 px-[max(20px,5vw)] pt-2 pb-5 text-[13px] text-muted-foreground short:pb-4">
                <a href="{{ route('home') }}" class="flex items-center gap-1 text-muted-foreground"><x-ui.icon name="arrow-left" class="size-3.5" /> {{ __('Home') }}</a>
                <span class="flex-1"></span>
                <a href="{{ route('privacy') }}" class="text-muted-foreground">{{ __('Privacy') }}</a>
                <a href="{{ route('terms') }}" class="text-muted-foreground">{{ __('Terms') }}</a>
                <button type="button" x-data @click="$dispatch('apx-cookie-settings')" class="cursor-pointer hover:text-foreground">{{ __('Cookies') }}</button>
                <button type="button" x-data="themeToggle" @click="toggle($event)" class="grid size-8 cursor-pointer place-items-center hover:text-foreground"
                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" aria-label="{{ __('Switch colour theme') }}">
                    <x-ui.icon name="moon" class="size-4" x-show="! dark" />
                    <x-ui.icon name="sun" class="size-4" x-show="dark" x-cloak />
                </button>
            </div>
        </div>
    </div>
</x-layouts::app>
