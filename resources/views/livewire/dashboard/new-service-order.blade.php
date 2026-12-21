<form wire:submit="submit" class="grid max-w-2xl gap-5">
    @if ($provided)
        <x-ui.card :title="__('Service')">
            <p class="font-semibold">{{ __(':title, by :name', ['title' => $provided->title, 'name' => $provided->profile->name]) }}</p>
            <p class="mt-1 text-sm text-muted-foreground"><span class="font-mono">{{ $provided->priceLabel() }}</span>@if ($provided->duration) · {{ $provided->duration }}@endif</p>
            @if ($provided->information_needed) <p class="mt-3 text-sm"><b>{{ __('They need:') }}</b> {{ $provided->information_needed }}</p> @endif
            <p class="mt-3 text-sm text-muted-foreground">{{ __(':name accepts the order with a date:value. Nothing is charged now.', ['name' => $provided->profile->name, 'value' => $provided->price_minor === null ? __(' and a price') : '']) }}</p>
        </x-ui.card>
    @elseif ($chosen)
        <x-ui.card :title="__('Package')">
            <p class="font-semibold">{{ $chosen->service?->name }}: {{ $chosen->title }}</p>
            <p class="mt-1 text-sm text-muted-foreground"><span class="font-mono">{{ $chosen->priceLabel() }}</span>@if ($chosen->duration) · {{ $chosen->duration }}@endif</p>
            <ul class="mt-3 grid gap-1 text-[15px]">
                @foreach ($chosen->scope ?? [] as $item) <li class="flex gap-2"><x-ui.icon name="check" class="mt-1 size-4 flex-none text-up" /> {{ $item }}</li> @endforeach
            </ul>
            <p class="mt-3 text-sm text-muted-foreground">{{ __('The team confirms the price and a date when they accept the order. Nothing is charged now.') }}</p>
        </x-ui.card>
    @else
        <x-ui.field :label="__('Title')" for="no-title" :error="$errors->first('title')">
            <x-ui.input id="no-title" wire:model="title" maxlength="160" :placeholder="__('Resource estimate for a tin licence in Ntungamo')" />
        </x-ui.field>
    @endif
    <x-ui.field :label="__('What you need')" for="no-req" :hint="__('The site and district, what you have already (reports, samples, licences), what you want at the end, and when.')" :error="$errors->first('requirements')">
        <x-ui.textarea id="no-req" wire:model="requirements" rows="8" maxlength="10000" />
    </x-ui.field>
    <div class="flex flex-wrap gap-2">
        <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon name="send" /> {{ __('Send the order') }}</x-ui.button>
        <x-ui.button variant="ghost" :href="route('services.index')">{{ __('Back to services') }}</x-ui.button>
    </div>
</form>
