{{--
    APX · Cookie banner (D-17). Shown until the visitor chooses; reopened from the
    footer ("Cookie settings") with the apx-cookie-settings event. Rendered visible
    by the server only when no valid choice exists, so returning visitors never see a flash.
    Reject is exactly as prominent as accept; optional categories start unticked.
--}}
@php
    $consent = app(\App\Support\CookieConsent::class);
    $config = config('privacy.consent');
    $categories = $config['categories'];
@endphp

<div x-data="cookieConsent(@js(['cookie' => $config['cookie'], 'version' => $config['version'], 'days' => $config['days'], 'categories' => array_keys($categories)]))"
     @apx-cookie-settings.window="reopen()" @apx-consent-grant.window="grant($event.detail)">
    <section x-ref="panel" x-show="open" @if ($consent->given()) style="display: none" @endif
             x-transition:enter="transition duration-300 ease-out-expo" x-transition:enter-start="translate-y-4 opacity-0"
             x-transition:leave="transition duration-150" x-transition:leave-end="translate-y-4 opacity-0"
             role="region" aria-labelledby="cookie-banner-title"
             class="fixed inset-x-0 bottom-0 z-50 border-t border-border bg-card shadow-[0_-4px_16px_rgb(0_0_0/0.10)] sm:inset-x-auto sm:bottom-4 sm:left-4 sm:w-[min(460px,calc(100vw-2rem))] sm:rounded sm:border">
        <div class="max-h-[80dvh] overflow-y-auto p-[18px]">
            <h2 id="cookie-banner-title" class="flex items-center gap-2 text-lg font-bold [font-stretch:100%] tracking-normal">
                <x-ui.icon name="cookie" class="size-5 text-muted-foreground" /> {{ __('Cookies on APXTRACT') }}
            </h2>
            <p class="mt-2 text-sm text-muted-foreground">
                {{ __('We use cookies that the site needs to work, such as keeping you signed in. With your permission we also use optional extras, such as the atlas map. You can change your mind at any time from') }} <i>{{ __('Cookie settings') }}</i> {{ __('at the bottom of every page.') }}
                <a href="{{ route('cookies') }}">{{ __('Read about cookies') }}</a>.
            </p>

            <fieldset x-cloak x-show="customise" x-collapse class="mt-3 border-t border-border-soft pt-2">
                <legend class="sr-only">{{ __('Choose which cookies to allow') }}</legend>
                <x-ui.checkbox id="consent-necessary" :label="__('Necessary')" :description="__('Sign-in, security and your cookie choice. Always on.')" checked disabled />
                @foreach ($categories as $key => $text)
                    <x-ui.checkbox :id="'consent-'.$key" :label="ucfirst($key)" :description="ucfirst(\Illuminate\Support\Str::after($text, ': ')).(in_array($key, $config['in_use'] ?? [], true) ? '' : __(' Not used yet.'))" x-model="choices.{{ $key }}" />
                @endforeach
            </fieldset>

            <p x-cloak x-show="gpc && ! customise" class="mt-2 text-[13px] text-muted-foreground">{{ __('Your browser sends a Global Privacy Control signal. Optional cookies stay off unless you turn them on.') }}</p>

            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                <x-ui.button variant="default" @click="rejectAll()">{{ __('Reject optional') }}</x-ui.button>
                <x-ui.button variant="default" @click="acceptAll()">{{ __('Accept all') }}</x-ui.button>
                <x-ui.button variant="link" class="sm:col-span-2" x-show="! customise" @click="customise = true">{{ __('Choose cookies') }}</x-ui.button>
                <x-ui.button x-cloak x-show="customise" class="sm:col-span-2" @click="saveChoices()">{{ __('Save my choices') }}</x-ui.button>
            </div>
        </div>
    </section>
</div>
