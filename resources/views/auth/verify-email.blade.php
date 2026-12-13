<x-layouts::app title="Verify your email" noindex>
    <x-apx.auth-card title="Check your inbox" description="We sent a verification link to {{ auth()->user()->email }}. Open it to finish setting up your account.">
        @if (session('status') === 'verification-link-sent')
            <x-ui.alert variant="success" class="mb-5">A new verification link has been sent.</x-ui.alert>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" variant="default" class="w-full">Resend verification email</x-ui.button>
        </form>
    </x-apx.auth-card>
</x-layouts::app>
