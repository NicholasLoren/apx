<x-ui.card :title="__('Rates for one provider or category')" :description="__('For services only. A provider\'s rate wins over its category\'s, which wins over the default. Orders keep the rate they were agreed at.')">
    @if ($rates->isEmpty())
        <p class="text-sm text-muted-foreground">{{ __('None yet: every service uses the default rate.') }}</p>
    @else
        <ul class="grid gap-2 text-[15px]">
            @foreach ($rates as $r)
                <li wire:key="cr-{{ $r->id }}" class="flex flex-wrap items-center gap-2 border-b border-border-soft pb-2 last:border-0">
                    <x-ui.badge variant="outline">{{ $r->provider_id ? __('Provider') : __('Category') }}</x-ui.badge>
                    <span class="min-w-0 flex-1">{{ $r->provider_id ? ($r->provider?->name ?? '—') : ($categories[$r->category] ?? $r->category) }}
                        @if ($r->note) <span class="block text-sm text-muted-foreground">{{ $r->note }}</span> @endif</span>
                    <b class="font-mono">{{ rtrim(rtrim(number_format($r->rate, 2, '.', ''), '0'), '.') }}%</b>
                    @if ($canEdit)
                        <x-ui.button size="sm" variant="ghost-danger" wire:click="remove({{ $r->id }})" :aria-label="__('Remove this rate')" :data-confirm-label="__('Remove')"
                                     wire:confirm="{{ __('Remove this rate? The default applies to new orders.') }}"><x-ui.icon name="trash-2" /></x-ui.button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canEdit)
        <form wire:submit="add" class="mt-5 grid gap-4 border-t border-border-soft pt-4" novalidate>
            <fieldset class="flex flex-wrap items-center gap-x-4">
                <legend class="mb-1 text-sm font-semibold">{{ __('Applies to') }}</legend>
                <x-ui.radio id="cr-scope-provider" name="cr-scope" value="provider" wire:model.live="scope" :label="__('One provider')" />
                <x-ui.radio id="cr-scope-category" name="cr-scope" value="category" wire:model.live="scope" :label="__('One category')" />
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_140px]">
                @if ($scope === 'provider')
                    <x-ui.field :label="__('Provider')" for="cr-provider" :error="$errors->first('provider')">
                        <x-ui.select id="cr-provider" wire:model="provider" :options="$providers" :placeholder="__('Choose an expert or company')" :invalid="$errors->has('provider')" />
                    </x-ui.field>
                @else
                    <x-ui.field :label="__('Service category')" for="cr-category" :error="$errors->first('category')">
                        <x-ui.select id="cr-category" wire:model="category" :options="$categories" :placeholder="__('Choose a category')" :invalid="$errors->has('category')" />
                    </x-ui.field>
                @endif
                <x-ui.field :label="__('Rate')" for="cr-rate" :error="$errors->first('rate')" :hint="__(':min% to :max%', ['min' => $range[0], 'max' => $range[1]])">
                    <x-ui.number-input id="cr-rate" :decimals="2" wire:model="rate" :invalid="$errors->has('rate')" aria-describedby="cr-rate-hint cr-rate-error" />
                </x-ui.field>
            </div>
            <x-ui.field :label="__('Note')" for="cr-note" :hint="__('Why, for the team. Optional.')">
                <x-ui.input id="cr-note" wire:model="note" maxlength="255" aria-describedby="cr-note-hint" />
            </x-ui.field>
            <div><x-ui.button type="submit" wire:loading.attr="disabled" wire:target="add">{{ __('Save rate') }}</x-ui.button></div>
        </form>
    @endif
</x-ui.card>
