<x-apx.auth-shell :title="__('Check your inbox')" specimen="columbite-tantalite"
    :lead="__('We sent a link to :email. Open it to finish setting up your account.', ['email' => auth()->user()->email])">
    <ol class="grid gap-3 text-[15px]">
        <li class="flex gap-3"><x-ui.icon name="mail" class="mt-0.5 size-5 flex-none text-muted-foreground" /> {{ __('Look for an email from APXTRACT. It can take a minute.') }}</li>
        <li class="flex gap-3"><x-ui.icon name="mouse-pointer-click" class="mt-0.5 size-5 flex-none text-muted-foreground" /> {{ __('Open the link on any device. It works once and expires in 60 minutes.') }}</li>
    </ol>

    @if (session('status') === 'verification-link-sent')
        <x-ui.alert variant="success" class="mt-6" role="status">{{ __('We sent a new link. Older links no longer work.') }}</x-ui.alert>
    @endif

    <div class="mt-8 flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-ui.button type="submit" variant="default" ::disabled="busy">
                <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
                {{ __('Send the link again') }}
            </x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">{{ __('Use a different email') }}</x-ui.button>
        </form>
    </div>
    <p class="mt-6 text-sm text-muted-foreground">{{ __('Nothing after a few minutes? Check your spam folder, or add :value to your contacts.', ['value' => config('mail.from.address')]) }}</p>
</x-apx.auth-shell>
