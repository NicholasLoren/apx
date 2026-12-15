<div class="flex flex-wrap items-start gap-5">
    <x-ui.avatar :user="$user" class="size-24 text-3xl" :label="$user->avatarUrl() ? 'Your profile photo' : 'Your initials, shown until you add a photo'" />
    <div class="min-w-0 flex-1 basis-60">
        <x-ui.image-upload model="photo" :multiple="false" aspect="1:1" :max="512" :min="[96, 96]" id="avatar-upload"
                           :label="$user->avatarUrl() ? 'Change photo' : 'Add a photo'" hint="Or drop it here. You can crop it to a square first." />
        @error('photo') <p class="mt-2 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
        <p class="mt-2 text-sm text-muted-foreground">Shown to the team and to people you work with on {{ config('app.name') }}. JPEG, PNG or WebP up to {{ setting('uploads.avatar_mb') }} MB; saved as WebP without location data.</p>
        @if ($user->avatarUrl())
            <x-ui.button size="sm" variant="ghost-danger" class="mt-2" wire:click="remove" wire:confirm="Remove your profile photo?">Remove photo</x-ui.button>
        @endif
    </div>
</div>
