<x-apx.auth-shell :title="__('Choose a new password')" specimen="beryllium"
    :lead="__('Pick a password you don\'t use anywhere else. You\'ll be signed in when it\'s saved.')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4 short:space-y-3" novalidate x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.field :label="__('Email')" for="email">
            <x-ui.input id="email" name="email" type="email" :value="old('email', $request->email)" required autocomplete="username"
                        :invalid="$errors->has('email')" aria-describedby="email-error" />
        </x-ui.field>
        <x-ui.field :label="__('New password')" for="password">
            <x-ui.password-input id="password" name="password" new required autofocus autocomplete="new-password"
                                 :invalid="$errors->has('password')" aria-describedby="password-error" />
        </x-ui.field>
        <x-ui.button type="submit" size="lg" class="w-full short:min-h-11" ::disabled="busy">
            <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
            {{ __('Save new password') }}
        </x-ui.button>
    </form>
</x-apx.auth-shell>
