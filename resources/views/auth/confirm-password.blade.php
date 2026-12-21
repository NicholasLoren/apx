<x-apx.auth-shell :title="__('Confirm it\'s you')" specimen="gold"
    :lead="__('You\'re about to change something sensitive. Enter your password to continue.')">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4 short:space-y-3" novalidate x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-ui.field :label="__('Password')" for="password">
            <x-ui.password-input id="password" name="password" required autofocus autocomplete="current-password"
                                 :invalid="$errors->has('password')" aria-describedby="password-error" />
        </x-ui.field>
        <x-ui.button type="submit" size="lg" class="w-full short:min-h-11" ::disabled="busy">
            <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
            {{ __('Continue') }}
        </x-ui.button>
    </form>
</x-apx.auth-shell>
