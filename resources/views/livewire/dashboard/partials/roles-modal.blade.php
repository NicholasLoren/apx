{{-- "Change roles" dialog for App\Livewire\Concerns\EditsUserRoles. Needs $editingUser and $assignable. --}}
@php use App\Enums\Role; @endphp
    <x-ui.modal model="editing" :title="__('Change roles').($editingUser ? ' of '.$editingUser->name : '')">
        <form wire:submit="saveRoles" id="roles-form">
            <fieldset>
                <legend class="text-sm text-muted-foreground">{{ __('A person gets the widest grant of all their roles. Team roles sign in with a password only.') }}</legend>
                <div class="mt-3 space-y-1">
                    @foreach (Role::cases() as $r)
                        @php $allowed = in_array($r, $assignable, true); @endphp
                        <label @class(['flex items-start gap-3 rounded px-2 py-2', 'hover:bg-card-head cursor-pointer' => $allowed, 'opacity-60' => ! $allowed])>
                            <input type="checkbox" value="{{ $r->value }}" wire:model="roles" @disabled(! $allowed) class="mt-1 size-[18px] accent-link">
                            <span><span class="block font-semibold">{{ $r->label() }} @unless ($allowed) <span class="text-xs font-normal text-muted-foreground">{{ __('(super admin only)') }}</span> @endunless</span>
                                <span class="block text-sm text-muted-foreground">{{ $r->describe() }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @error('roles') <p class="mt-3 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
        </form>
        <x-slot:footer>
            <x-ui.button variant="default" wire:click="cancelRoles">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" form="roles-form" wire:loading.attr="disabled" wire:target="saveRoles">{{ __('Save roles') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
