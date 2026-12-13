<x-layouts::app title="Log in" noindex>
    <x-apx.auth-card title="Log in" description="Welcome back to APXTRACT.">
        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <x-ui.field label="Email" for="email">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="email"
                            :invalid="$errors->has('email')" aria-describedby="email-error" />
            </x-ui.field>
            <x-ui.field label="Password" for="password">
                <x-ui.input id="password" name="password" type="password" required autocomplete="current-password" />
            </x-ui.field>
            <div class="flex items-center justify-between gap-4">
                <x-ui.checkbox name="remember" id="remember" label="Remember me" />
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-primary hover:underline">Forgot password?</a>
            </div>
            <x-ui.button type="submit" class="w-full">Log in</x-ui.button>
        </form>
        <x-slot:below>New to APXTRACT? <a href="{{ route('register') }}" class="font-medium text-primary hover:underline">Create an account</a></x-slot:below>
    </x-apx.auth-card>
</x-layouts::app>
