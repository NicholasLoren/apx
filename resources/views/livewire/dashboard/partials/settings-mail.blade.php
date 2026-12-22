{{-- Settings → Email delivery: send a test through the saved settings (FR-130). --}}
<x-ui.card :title="__('Send a test email')" :description="__('Save your changes first: the test uses the saved settings.')">
    <p class="mb-4 text-[15px]">
        @switch(config('mail.default'))
            @case('smtp') {{ __('Emails go through :host, port :port, from :from.', ['host' => config('mail.mailers.smtp.host'), 'port' => config('mail.mailers.smtp.port'), 'from' => config('mail.from.address')]) }} @break
            @case('log') {{ __('Emails are written to the log, not sent. Nobody receives them.') }} @break
            @default {{ __('Emails go through the server\'s own settings (:mailer), from :from.', ['mailer' => config('mail.default'), 'from' => config('mail.from.address')]) }}
        @endswitch
    </p>
    @if ($canEdit)
        <form wire:submit="sendTestEmail" class="flex flex-wrap items-start gap-2" novalidate>
            <div class="min-w-0 flex-1 basis-64">
                <label for="test-to" class="sr-only">{{ __('Send the test to') }}</label>
                <x-ui.input id="test-to" type="email" wire:model="testTo" :invalid="$errors->has('testTo')" autocomplete="email" aria-describedby="test-to-error" />
                @error('testTo') <p id="test-to-error" class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
            </div>
            <x-ui.button type="submit" variant="default"><x-ui.icon name="send" /> {{ __('Send test email') }}</x-ui.button>
        </form>
    @endif
    @if ($testResult)
        <x-ui.alert :variant="$testResult['ok'] ? 'success' : 'danger'" class="mt-4">{{ $testResult['message'] }}</x-ui.alert>
    @endif
</x-ui.card>
