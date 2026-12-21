<div class="flex flex-wrap gap-2">
    @auth
        @unless ($own)
            <x-ui.button size="sm" variant="default" wire:click="toggleSave" :aria-pressed="$saved ? 'true' : 'false'">
                <x-ui.icon :name="$saved ? 'bookmark-check' : 'bookmark'" /> {{ $saved ? __('Saved') : __('Save offer') }}
            </x-ui.button>
            <x-ui.button size="sm" variant="default" wire:click="toggleFollow" :aria-pressed="$following ? 'true' : 'false'">
                <x-ui.icon :name="$following ? 'user-check' : 'user-plus'" /> {{ $following ? __('Following the seller') : __('Follow the seller') }}
            </x-ui.button>
        @endunless
    @else
        <x-ui.button size="sm" variant="default" :href="route('login')"><x-ui.icon name="bookmark" /> {{ __('Sign in to save this offer') }}</x-ui.button>
    @endauth
    <p class="basis-full text-[13px] text-muted-foreground">{{ __('We tell you when a saved offer gets cheaper or comes back, and when a seller you follow lists a new offer.') }} <a href="{{ App\Support\Content\Help::url('save-offers-and-follow-sellers') }}">{{ __('More about saving') }}</a></p>
</div>
