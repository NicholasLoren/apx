@php
    // Fortify reports a failed or throttled login on `email`. It is about the pair,
    // not the field, so it is shown once at the top and both fields are marked.
    $failed = $errors->first('email');
@endphp

<x-apx.auth-shell :title="__('Log in')" specimen="tin"
    :lead="__('Use your email and password, or the Google or X account you joined with.')"
    :switch="setting('general.registration_open') ? [__('New to ').config('app.name').'?', __('Create an account'), route('register')] : null">
    <x-apx.social-sign-in :verb="__('log in')" />

    @if ($failed)
        <x-ui.alert variant="danger" class="mb-5" role="alert">
            {{ $failed }}
            <a href="{{ route('password.request') }}" class="mt-1 block font-semibold">{{ __('Reset your password') }}</a>
        </x-ui.alert>
    @endif

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-5">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4 short:space-y-3" novalidate
          x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-ui.field :label="__('Email')" for="email" error="">
            <x-ui.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email" spellcheck="false"
                        :invalid="(bool) $failed" />
        </x-ui.field>

        <div class="space-y-1.5">
            <div class="flex items-baseline justify-between gap-4">
                <x-ui.label for="password">{{ __('Password') }}</x-ui.label>
                <a href="{{ route('password.request') }}" class="text-sm">{{ __('Forgot password?') }}</a>
            </div>
            <x-ui.password-input id="password" name="password" required autocomplete="current-password" :invalid="(bool) $failed" />
        </div>

        <x-ui.checkbox name="remember" id="remember" :label="__('Keep me signed in on this device')" :checked="(bool) old('remember')" />

        <x-ui.button type="submit" size="lg" class="w-full short:min-h-11" ::disabled="busy">
            <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
            {{ __('Log in') }}
        </x-ui.button>
    </form>
</x-apx.auth-shell>
