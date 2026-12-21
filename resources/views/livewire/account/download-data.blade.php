<div class="space-y-4">
    <p class="text-[15px]">
        {{ __('Get a copy of your profile, roles, consultation requests and the account activity we log, as a JSON file.') }}
    </p>
    @error('download')
        <x-ui.alert variant="warning">{{ $message }}</x-ui.alert>
    @enderror
    <x-ui.button variant="default" wire:click="download" wire:loading.attr="disabled" wire:target="download">
        <x-ui.icon name="download" wire:loading.remove wire:target="download" />
        <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="download" />
        {{ __('Download my data') }}
    </x-ui.button>
</div>
