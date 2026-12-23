{{-- Settings → Online payments: check the Pesapal account (FR-80, D-35). --}}
@php $pesapal = app(App\Support\Payments\Pesapal::class); @endphp

<x-ui.card :title="__('Check the Pesapal account')" :description="__('Save your changes first: the check uses the saved keys. It also registers the address Pesapal notifies about payments.')">
    <dl class="mb-4 grid gap-x-4 gap-y-1 text-[15px] sm:grid-cols-[max-content_minmax(0,1fr)]">
        <dt class="text-muted-foreground">{{ __('Account') }}</dt>
        <dd>{{ $pesapal->environment() === 'live' ? __('Live: real payments') : __('Sandbox: test payments, no real money') }}</dd>
        <dt class="text-muted-foreground">{{ __('Notification address') }}</dt>
        <dd class="font-mono text-sm break-all">{{ $pesapal->ipnUrl() }}</dd>
    </dl>
    @if ($pesapal->environment() === 'sandbox')
        <p class="mb-4 text-sm text-muted-foreground">
            {{ __('Pesapal publishes sandbox keys for a demo Ugandan merchant, and test cards, under Test data on its') }}
            <a href="https://developer.pesapal.com/" class="text-link underline underline-offset-[3px]" target="_blank" rel="noopener">{{ __('developer site') }}</a>.
            {{ __('Pesapal must be able to reach the notification address, so test on a server with a public address, not your own computer.') }}
        </p>
    @endif
    @if ($canEdit)
        <x-ui.button variant="default" wire:click="checkPesapal"><x-ui.icon name="plug" /> {{ __('Check the connection') }}</x-ui.button>
    @endif
    @if ($testResult)
        <x-ui.alert :variant="$testResult['ok'] ? 'success' : 'danger'" class="mt-4">{{ $testResult['message'] }}</x-ui.alert>
    @endif
</x-ui.card>
