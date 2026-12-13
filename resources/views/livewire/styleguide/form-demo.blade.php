<form wire:submit="submit" class="max-w-lg space-y-5" novalidate>
    @if ($sent)
        <x-ui.alert variant="success" title="Validated">Nothing was saved. This form only demonstrates Livewire validation.</x-ui.alert>
    @endif

    <x-ui.field label="Work email" for="demo-email" :error="$errors->first('email')" required>
        <x-ui.input id="demo-email" type="email" wire:model.live.blur="email" autocomplete="email"
                    :invalid="$errors->has('email')" aria-describedby="demo-email-error" />
    </x-ui.field>

    <x-ui.field label="Mineral of interest" for="demo-mineral" :error="$errors->first('mineral')" required>
        <x-ui.select id="demo-mineral" wire:model.live.blur="mineral" placeholder="Choose a mineral"
                     :options="['copper' => 'Copper', 'gold' => 'Gold', 'tin' => 'Tin', 'lithium' => 'Lithium']"
                     :invalid="$errors->has('mineral')" aria-describedby="demo-mineral-error" />
    </x-ui.field>

    <x-ui.field label="Message" for="demo-message" :error="$errors->first('message')" hint="20 to 500 characters." required>
        <x-ui.textarea id="demo-message" wire:model.live.blur="message"
                       :invalid="$errors->has('message')" aria-describedby="demo-message-hint demo-message-error" />
    </x-ui.field>

    <x-ui.button type="submit" wire:loading.attr="disabled">
        <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="submit" />
        Submit
    </x-ui.button>
</form>
