<x-apx.auth-shell title="Check your inbox" specimen="columbite-tantalite"
    lead="We sent a link to {{ auth()->user()->email }}. Open it to finish setting up your account.">
    <ol class="grid gap-3 text-[15px]">
        <li class="flex gap-3"><x-ui.icon name="mail" class="mt-0.5 size-5 flex-none text-muted-foreground" /> Look for an email from APXTRACT. It can take a minute.</li>
        <li class="flex gap-3"><x-ui.icon name="mouse-pointer-click" class="mt-0.5 size-5 flex-none text-muted-foreground" /> Open the link on any device. It works once and expires in 60 minutes.</li>
    </ol>

    @if (session('status') === 'verification-link-sent')
        <x-ui.alert variant="success" class="mt-6" role="status">We sent a new link. Older links no longer work.</x-ui.alert>
    @endif

    <div class="mt-8 flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-ui.button type="submit" variant="default" ::disabled="busy">
                <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
                Send the link again
            </x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">Use a different email</x-ui.button>
        </form>
    </div>
    <p class="mt-6 text-sm text-muted-foreground">Nothing after a few minutes? Check your spam folder, or add {{ config('mail.from.address') }} to your contacts.</p>
</x-apx.auth-shell>
