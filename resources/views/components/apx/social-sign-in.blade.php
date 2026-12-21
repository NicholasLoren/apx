{{--
    APX · "Continue with Google / X" buttons and the divider to the email form (D-18).
    Shows only providers that are configured (all of them in local development).
    `verb` names the email route below the divider: "log in" or "sign up".
--}}
@props(['verb' => 'log in'])

@php $providers = \App\Enums\SocialProvider::offered(); @endphp

@if ($providers)
    <div {{ $attributes->class('grid grid-cols-2 gap-2.5') }}>
        @foreach ($providers as $provider)
            <a href="{{ route('social.redirect', $provider) }}"
               x-data="{ going: false }" @click="going = true" :aria-busy="going.toString()"
               aria-label="{{ __('Continue with :label', ['label' => $provider->label()]) }}" @if (count($providers) % 2 && $loop->last) style="grid-column: 1 / -1" @endif
               class="relative flex h-11 items-center justify-center gap-2.5 rounded border border-border bg-card px-4 text-[15px] font-semibold text-foreground shadow-panel transition-[background-color,border-color] duration-150 hover:border-muted-foreground hover:bg-card-head hover:no-underline">
                <x-apx.brand-logo :brand="$provider->value" x-show="! going" />
                <x-ui.icon name="loader-circle" class="size-5 animate-spin" x-show="going" x-cloak />
                {{ $provider->label() }}
            </a>
        @endforeach
    </div>

    <div class="my-5 flex items-center gap-4 text-sm text-muted-foreground short:my-4" role="separator">
        <span class="h-px flex-1 bg-border"></span>
        {{ __('or :verb with email', ['verb' => $verb]) }}
        <span class="h-px flex-1 bg-border"></span>
    </div>
@endif
