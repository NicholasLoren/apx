<form wire:submit="delete" class="space-y-5" novalidate>
    <p class="text-[15px]">
        {{ __('This deletes your account and signs you out. Your consultation requests are kept without your name, email or details. You cannot undo this.') }}
    </p>
    @if ($hasPassword)
        <x-ui.field :label="__('Current password')" for="delete-password" :error="$errors->first('password')">
            <x-ui.input id="delete-password" type="password" wire:model="password" autocomplete="current-password"
                        :invalid="$errors->has('password')" aria-describedby="delete-password-error" />
        </x-ui.field>
    @else
        <x-ui.field :label="__('Type your email to confirm')" for="delete-password" :error="$errors->first('password')">
            <x-ui.input id="delete-password" type="email" wire:model="password" autocomplete="off"
                        :invalid="$errors->has('password')" aria-describedby="delete-password-error" />
        </x-ui.field>
    @endif
    <div>
        <x-ui.checkbox id="delete-confirm" wire:model="confirm" :label="__('I understand my account will be deleted permanently')"
                       aria-describedby="delete-confirm-error" />
        @error('confirm')
            <p id="delete-confirm-error" class="flex items-center gap-1.5 text-sm text-destructive" role="alert">
                <x-lucide-circle-alert class="size-4 shrink-0" aria-hidden="true" />
                {{ $message }}
            </p>
        @enderror
    </div>
    <x-ui.button type="submit" variant="destructive" wire:loading.attr="disabled" wire:target="delete">
        <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="delete" />
        {{ __('Delete my account') }}
    </x-ui.button>
</form>
