@php
    $cols = [
        __('Atlas') => [[__('Minerals'), route('atlas.index')], [__('Districts'), route('districts.index')], [__('Prices'), route('prices')], [__('News'), route('news')], [__('Specimens'), route('specimens')]],
        __('Marketplace') => [[__('Ore'), route('marketplace.index', ['type' => 'ore'])], [__('Tailings'), route('marketplace.index', ['type' => 'tailings'])], [__('Claims'), route('marketplace.index', ['type' => 'claim'])], [__('Equipment'), route('marketplace.index', ['type' => 'equipment'])]],
        __('Services') => [[__('Core services'), route('services.family', 'core')], [__('Governance'), route('services.family', 'governance')], [__('Project management'), route('services.show', 'project-management')], [__('Experts'), route('experts')]],
        __('Company') => [[__('About'), route('about')], [__('Help Center'), route('help.index')], [__('Standards'), route('standards')], [__('Book a consultation'), route('book')], [__('Privacy'), route('privacy')], [__('Cookies'), route('cookies')], [__('Terms'), route('terms')]],
    ];
    $photos = \App\Support\HomeContent::photos();
@endphp

<footer class="bg-bar text-[15px] text-zinc-400">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-10 pb-6">
        <div class="grid grid-cols-2 gap-6 lg:grid-cols-[1.4fr_repeat(4,minmax(0,1fr))]">
            <div class="col-span-2 lg:col-span-1">
                <p class="flex items-center gap-2.5 text-xl font-extrabold text-white [font-stretch:125%]"><x-apx.brand mark="size-[26px]" on-dark /></p>
                @if (setting('general.tagline') || setting('general.address'))
                    <p class="mt-2.5 max-w-[34ch]">{{ setting('general.tagline') ? rtrim(setting('general.tagline'), '.').'.' : '' }} {{ setting('general.address') }}</p>
                @endif
                @if (setting('general.contact_email') || setting('general.contact_phone'))
                    <p class="mt-2 space-x-3">
                        @if ($e = setting('general.contact_email')) <a href="mailto:{{ $e }}" class="text-white">{{ $e }}</a> @endif
                        @if ($p = setting('general.contact_phone')) <a href="tel:{{ $p }}" class="text-white">{{ App\Support\Format::phone($p) }}</a> @endif
                    </p>
                @endif
            </div>
            @foreach ($cols as $heading => $links)
                <div>
                    <h2 class="mb-2.5 text-[15px] font-bold text-white [font-stretch:100%]">{{ $heading }}</h2>
                    <ul class="grid gap-1.5">
                        @foreach ($links as [$text, $href])
                            <li><a href="{{ $href }}" class="inline-flex items-center text-zinc-300">{{ $text }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <details class="mt-4 text-[13px]">
            <summary class="cursor-pointer text-zinc-300">{{ __('Photo credits') }}</summary>
            <ul class="mt-2 grid gap-1">
                @foreach ($photos as $name => $p)
                    <li>{{ \Illuminate\Support\Str::headline($name) }}: {{ $p['author'] ?: __('Unknown') }}, {{ $p['license'] }}, <a href="{{ $p['source'] }}" rel="noopener" class="text-zinc-300">{{ __('Wikimedia Commons') }}</a></li>
                @endforeach
            </ul>
        </details>

        <div class="mt-8 flex flex-wrap justify-between gap-4 border-t border-zinc-800 pt-4 text-[13px]">
            <span>{{ __('© :year :value. Prices are indicative and are not an offer to buy or sell.', ['year' => now()->year, 'value' => config('app.name')]) }}</span>
            <button type="button" class="cursor-pointer text-zinc-300 underline-offset-4 hover:underline" @click="$dispatch('apx-cookie-settings')" x-data>{{ __('Cookie settings') }}</button>
        </div>
    </div>
</footer>
