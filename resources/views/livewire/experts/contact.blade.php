<div>
    @if ($sent)
        <x-ui.alert variant="success" role="status">{{ $sent }}</x-ui.alert>
    @else
        <form wire:submit="send" class="grid gap-4" novalidate>
            @if ($takesWork)
                <div class="flex gap-1 rounded border border-border bg-card-head p-1" role="group" aria-label="{{ __('What you want') }}">
                    @foreach (['enquiry' => 'Ask a question', 'hire' => 'Hire'] as $key => $label)
                        <button type="button" wire:click="$set('intent', '{{ $key }}')" aria-pressed="{{ $intent === $key ? 'true' : 'false' }}"
                                class="min-h-10 flex-1 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card aria-pressed:text-foreground aria-pressed:shadow-panel">{{ $label }}</button>
                    @endforeach
                </div>
            @endif
            @error('intent') <x-ui.alert variant="warning">{{ $message }}</x-ui.alert> @enderror
            @if ($intent === 'hire' && ! auth()->user()?->can('service-orders.create'))
                <p class="text-[15px]">{{ __('Hiring opens an order that :name accepts with a price and date, and that tracks the work to delivery.', ['name' => $profile->name]) }}</p>
                <x-ui.button :href="route('login')"><x-ui.icon name="log-in" /> {{ __('Sign in to hire') }}</x-ui.button>
                @if (setting('general.registration_open')) <p class="text-sm text-muted-foreground">{{ __('No account?') }} <a href="{{ route('register') }}">{{ __('Create one') }}</a>{{ __(', or ask a question without one.') }}</p> @endif
            @else
            @if ($intent === 'hire')
                <x-ui.field :label="__('Title')" for="c-title" :error="$errors->first('title')">
                    <x-ui.input id="c-title" wire:model="title" maxlength="160" :placeholder="__('Mapping programme near Kilembe')" />
                </x-ui.field>
            @endif
            <x-ui.field :label="$intent === 'hire' ? __('The work') : __('Your message')" for="c-body" :error="$errors->first('body')">
                <x-ui.textarea id="c-body" wire:model.live.blur="body" rows="5" maxlength="2000" :invalid="$errors->has('body')"
                    :placeholder="$intent === 'hire' ? __('What you need done, where (district, site), when, and any budget.') : __('Your question.')" />
            </x-ui.field>
            @guest
                <x-ui.field :label="__('Name')" for="c-name" :error="$errors->first('name')">
                    <x-ui.input id="c-name" wire:model.live.blur="name" autocomplete="name" :invalid="$errors->has('name')" />
                </x-ui.field>
                <x-ui.field :label="__('Email')" for="c-email" :error="$errors->first('email')">
                    <x-ui.input id="c-email" type="email" wire:model.live.blur="email" autocomplete="email" :invalid="$errors->has('email')" />
                </x-ui.field>
            @endguest
            @if ($intent !== 'hire')
                <x-ui.field :label="__('Phone (optional)')" for="c-phone" :error="$errors->first('phone')">
                    <x-ui.phone-input id="c-phone" wire:model.live.blur="phone" :invalid="$errors->has('phone')" />
                </x-ui.field>
            @endif
            <div class="sr-only" aria-hidden="true"><label for="c-website">{{ __('Website') }}</label><input id="c-website" wire:model="website" tabindex="-1" autocomplete="off"></div>
            <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon :name="$intent === 'hire' ? 'briefcase' : 'send'" /> {{ $intent === 'hire' ? __('Send the hire request') : __('Send') }}</x-ui.button>
            <p class="text-xs text-muted-foreground">
                @if ($intent === 'hire')
                    {{ __(':name sees your name and the request, and replies with a price and date on the order.', ['name' => $profile->name]) }}
                @else
                    @guest {{ __('We email you a link to confirm your address first.') }} @endguest
                    {{ __(':name sees your name, email and phone, and replies to you directly.', ['name' => $profile->name]) }}
                @endif
                <a href="{{ route('privacy') }}" class="text-link underline">{{ __('Privacy') }}</a>
            </p>
            @endif
        </form>
    @endif
</div>
