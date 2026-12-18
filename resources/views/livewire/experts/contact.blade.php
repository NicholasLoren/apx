<div>
    @if ($sent)
        <x-ui.alert variant="success" role="status">{{ $sent }}</x-ui.alert>
    @else
        <form wire:submit="send" class="grid gap-4" novalidate>
            @if ($takesWork)
                <div class="flex gap-1 rounded border border-border bg-card-head p-1" role="group" aria-label="What you want">
                    @foreach (['enquiry' => 'Ask a question', 'hire' => 'Hire'] as $key => $label)
                        <button type="button" wire:click="$set('intent', '{{ $key }}')" aria-pressed="{{ $intent === $key ? 'true' : 'false' }}"
                                class="min-h-10 flex-1 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card aria-pressed:text-foreground aria-pressed:shadow-panel">{{ $label }}</button>
                    @endforeach
                </div>
            @endif
            @error('intent') <x-ui.alert variant="warning">{{ $message }}</x-ui.alert> @enderror
            <x-ui.field :label="$intent === 'hire' ? 'The work' : 'Your message'" for="c-body" :error="$errors->first('body')">
                <x-ui.textarea id="c-body" wire:model.live.blur="body" rows="5" maxlength="2000" :invalid="$errors->has('body')"
                    :placeholder="$intent === 'hire' ? 'What you need done, where (district, site), when, and any budget.' : 'Your question.'" />
            </x-ui.field>
            @guest
                <x-ui.field label="Name" for="c-name" :error="$errors->first('name')">
                    <x-ui.input id="c-name" wire:model.live.blur="name" autocomplete="name" :invalid="$errors->has('name')" />
                </x-ui.field>
                <x-ui.field label="Email" for="c-email" :error="$errors->first('email')">
                    <x-ui.input id="c-email" type="email" wire:model.live.blur="email" autocomplete="email" :invalid="$errors->has('email')" />
                </x-ui.field>
            @endguest
            <x-ui.field label="Phone (optional)" for="c-phone" :error="$errors->first('phone')">
                <x-ui.phone-input id="c-phone" wire:model.live.blur="phone" :invalid="$errors->has('phone')" />
            </x-ui.field>
            <div class="sr-only" aria-hidden="true"><label for="c-website">Website</label><input id="c-website" wire:model="website" tabindex="-1" autocomplete="off"></div>
            <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon :name="$intent === 'hire' ? 'briefcase' : 'send'" /> {{ $intent === 'hire' ? 'Send the hire request' : 'Send' }}</x-ui.button>
            <p class="text-xs text-muted-foreground">
                @guest We email you a link to confirm your address first. @endguest
                {{ $profile->name }} sees your name, email and phone, and replies to you directly.
                @if ($intent === 'hire') Agree the scope and fee with them; {{ config('app.name') }} is not a party to the engagement yet. @endif
                <a href="{{ route('privacy') }}" class="text-link underline">Privacy</a>
            </p>
        </form>
    @endif
</div>
