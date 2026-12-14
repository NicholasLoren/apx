<x-layouts::app title="Create an account" noindex>
    <x-apx.auth-card title="Create an account" description="Free for buyers, investors and researchers. Professionals, companies and listers can request their role after signing up.">
        <form method="POST" action="{{ route('register') }}" class="space-y-5">
            @csrf
            <x-ui.field label="Full name" for="name">
                <x-ui.input id="name" name="name" :value="old('name')" required autofocus autocomplete="name"
                            :invalid="$errors->has('name')" aria-describedby="name-error" />
            </x-ui.field>
            <x-ui.field label="Email" for="email">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" required autocomplete="email"
                            :invalid="$errors->has('email')" aria-describedby="email-error" />
            </x-ui.field>
            <x-ui.field label="Password" for="password" hint="At least 8 characters.">
                <x-ui.input id="password" name="password" type="password" required autocomplete="new-password"
                            :invalid="$errors->has('password')" aria-describedby="password-hint password-error" />
            </x-ui.field>
            <x-ui.field label="Confirm password" for="password_confirmation">
                <x-ui.input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
            </x-ui.field>
            <x-ui.button type="submit" class="w-full">Create account</x-ui.button>
            <p class="text-[13px] text-muted-foreground">
                By creating an account you agree to our <a href="{{ url('/terms') }}" class="font-medium text-primary hover:underline">terms</a>.
                We handle your data as described in our <a href="{{ url('/privacy') }}" class="font-medium text-primary hover:underline">privacy notice</a>.
            </p>
        </form>
        <x-slot:below>Already have an account? <a href="{{ route('login') }}" class="font-medium text-primary hover:underline">Log in</a></x-slot:below>
    </x-apx.auth-card>
</x-layouts::app>
