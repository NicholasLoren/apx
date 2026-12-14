<div>
    @if ($sent)
        <x-ui.alert variant="success" title="Request received">
            A coordinator will call or email you within one working day.
        </x-ui.alert>
        <x-ui.button variant="link" class="mt-3" wire:click="$set('sent', false)">Send another request</x-ui.button>
    @else
        <form wire:submit="submit" class="space-y-3.5" novalidate>
            <x-ui.field label="Full name" for="c-name" :error="$errors->first('name')">
                <x-ui.input id="c-name" wire:model.live.blur="name" autocomplete="name" :invalid="$errors->has('name')" aria-describedby="c-name-error" />
            </x-ui.field>
            <x-ui.field label="Work email" for="c-email" :error="$errors->first('email')">
                <x-ui.input id="c-email" type="email" wire:model.live.blur="email" autocomplete="email" :invalid="$errors->has('email')" aria-describedby="c-email-error" />
            </x-ui.field>
            <x-ui.field label="What do you need?" for="c-service" :error="$errors->first('service')">
                <x-ui.select id="c-service" wire:model.live="service" placeholder="Choose a service" :options="$services" :invalid="$errors->has('service')" aria-describedby="c-service-error" />
            </x-ui.field>
            <x-ui.field label="Project details" for="c-details" :error="$errors->first('details')">
                <x-ui.textarea id="c-details" wire:model.live.blur="details" placeholder="Mineral, district and what you want to achieve" :invalid="$errors->has('details')" aria-describedby="c-details-error" />
            </x-ui.field>
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="submit">
                <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="submit" />
                Request a call back
            </x-ui.button>
            <p class="text-[13px] text-muted-foreground">
                We reply within one working day. We use these details only to answer your request.
                See our <a href="{{ url('/privacy') }}" class="font-medium text-link underline underline-offset-[3px]">privacy notice</a>.
            </p>
        </form>
    @endif
</div>
