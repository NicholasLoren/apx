<x-layouts::app title="Confirm your password" noindex>
    <x-apx.auth-card title="Confirm your password" description="This is a protected area. Enter your password to continue.">
        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
            @csrf
            <x-ui.field label="Password" for="password">
                <x-ui.input id="password" name="password" type="password" required autofocus autocomplete="current-password"
                            :invalid="$errors->has('password')" aria-describedby="password-error" />
            </x-ui.field>
            <x-ui.button type="submit" class="w-full">Confirm</x-ui.button>
        </form>
    </x-apx.auth-card>
</x-layouts::app>
