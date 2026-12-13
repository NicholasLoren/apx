<x-layouts::app title="Reset your password" noindex>
    <x-apx.auth-card title="Reset your password" description="Enter your email and we'll send you a link to choose a new password.">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf
            <x-ui.field label="Email" for="email">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="email"
                            :invalid="$errors->has('email')" aria-describedby="email-error" />
            </x-ui.field>
            <x-ui.button type="submit" class="w-full">Email reset link</x-ui.button>
        </form>
        <x-slot:below><a href="{{ route('login') }}" class="font-medium text-primary hover:underline">Back to log in</a></x-slot:below>
    </x-apx.auth-card>
</x-layouts::app>
