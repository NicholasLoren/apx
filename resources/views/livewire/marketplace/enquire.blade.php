<div>
    @if ($sent)
        <x-ui.alert variant="success" role="status">{{ $sent }}</x-ui.alert>
    @else
        <form wire:submit="send" class="grid gap-4" novalidate>
            <x-ui.field label="Your message" for="q-body" :error="$errors->first('body')">
                <x-ui.textarea id="q-body" wire:model.live.blur="body" rows="4" maxlength="2000" :invalid="$errors->has('body')" placeholder="Quantity you need, where to deliver, when you can inspect." />
            </x-ui.field>
            @guest
                <x-ui.field label="Name" for="q-name" :error="$errors->first('name')">
                    <x-ui.input id="q-name" wire:model.live.blur="name" autocomplete="name" :invalid="$errors->has('name')" />
                </x-ui.field>
                <x-ui.field label="Email" for="q-email" :error="$errors->first('email')">
                    <x-ui.input id="q-email" type="email" wire:model.live.blur="email" autocomplete="email" :invalid="$errors->has('email')" />
                </x-ui.field>
            @endguest
            <x-ui.field label="Phone (optional)" for="q-phone" :error="$errors->first('phone')">
                <x-ui.input id="q-phone" type="tel" wire:model.live.blur="phone" autocomplete="tel" :invalid="$errors->has('phone')" />
            </x-ui.field>
            <div class="sr-only" aria-hidden="true"><label for="q-website">Website</label><input id="q-website" wire:model="website" tabindex="-1" autocomplete="off"></div>
            <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon name="send" /> Send to the seller</x-ui.button>
            <p class="text-xs text-muted-foreground">
                @guest We email you a link to confirm your address first. @endguest
                The seller sees your name, email and phone. <a href="{{ route('privacy') }}" class="text-link underline">Privacy</a>
            </p>
        </form>
    @endif
</div>
