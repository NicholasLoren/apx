<x-apx.auth-shell title="Reset your password" specimen="tungsten"
    lead="Enter the email you use for APXTRACT. We'll send a link to choose a new password. It works for accounts made with Google or X too."
    :switch="['Remembered it?', 'Log in', route('login')]">
    @if (session('status'))
        <x-ui.alert variant="success" title="Check your inbox" role="status">
            {{ session('status') }} The link expires in 60 minutes. If it doesn't arrive, check spam or try again.
        </x-ui.alert>
    @else
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4 short:space-y-3" novalidate x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-ui.field label="Email" for="email">
                <x-ui.input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="email" inputmode="email"
                            :invalid="$errors->has('email')" aria-describedby="email-error" />
            </x-ui.field>
            <x-ui.button type="submit" size="lg" class="w-full short:min-h-11" ::disabled="busy">
                <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
                Email me a reset link
            </x-ui.button>
        </form>
    @endif
</x-apx.auth-shell>
