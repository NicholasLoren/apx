<form wire:submit="save" class="space-y-4" novalidate>
    <x-ui.field :label="__('Mobile number')" for="sms-phone" :error="$errors->first('phone')"
                :hint="__('Used only to send you these updates. We never show it to other people or use it for marketing.')">
        <x-ui.phone-input id="sms-phone" wire:model="phone" :invalid="$errors->has('phone')" class="max-w-md" />
    </x-ui.field>
    <x-ui.checkbox id="sms-agree" wire:model="agree" :label="__('Send me updates by text message')"
                   :description="__('You can turn this off here at any time. Texts are free to receive.')" />
    @if ($updates)
        <div class="text-sm text-muted-foreground">
            <p class="mb-1">{{ __('You would get a text for:') }}</p>
            <ul class="list-disc space-y-0.5 pl-5">
                @foreach ($updates as $update) <li>{{ $update }}</li> @endforeach
            </ul>
        </div>
    @endif
    <x-ui.button type="submit">{{ __('Save text settings') }}</x-ui.button>
</form>
