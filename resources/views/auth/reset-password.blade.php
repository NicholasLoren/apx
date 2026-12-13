<x-layouts::app title="Choose a new password" noindex>
    <x-apx.auth-card title="Choose a new password">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-ui.field label="Email" for="email">
                <x-ui.input id="email" name="email" type="email" :value="old('email', $request->email)" required autocomplete="email"
                            :invalid="$errors->has('email')" aria-describedby="email-error" />
            </x-ui.field>
            <x-ui.field label="New password" for="password" hint="At least 8 characters.">
                <x-ui.input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                            :invalid="$errors->has('password')" aria-describedby="password-hint password-error" />
            </x-ui.field>
            <x-ui.field label="Confirm new password" for="password_confirmation">
                <x-ui.input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
            </x-ui.field>
            <x-ui.button type="submit" class="w-full">Save new password</x-ui.button>
        </form>
    </x-apx.auth-card>
</x-layouts::app>
