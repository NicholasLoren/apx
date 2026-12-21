<div class="flex flex-wrap items-start gap-5">
    <x-ui.avatar :user="$user" class="size-24 text-3xl" :label="$user->avatarUrl() ? __('Your profile photo') : __('Your initials, shown until you add a photo')" />
    <div class="min-w-0 flex-1 basis-60">
        <x-ui.image-upload model="photo" :multiple="false" aspect="1:1" :max="512" :min="[96, 96]" id="avatar-upload"
                           :label="$user->avatarUrl() ? __('Change photo') : __('Add a photo')" :hint="__('Or drop it here. You can crop it to a square first.')" />
        @error('photo') <p class="mt-2 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
        <p class="mt-2 text-sm text-muted-foreground">{{ __('Shown to the team and to people you work with on :value. JPEG, PNG or WebP up to :avatar_mb MB; saved as WebP without location data.', ['value' => config('app.name'), 'avatar_mb' => setting('uploads.avatar_mb')]) }}</p>
        @if ($user->avatarUrl())
            <x-ui.button size="sm" variant="ghost-danger" class="mt-2" wire:click="remove" wire:confirm="Remove your profile photo?">{{ __('Remove photo') }}</x-ui.button>
        @endif
    </div>
</div>
