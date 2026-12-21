@php $err = fn ($k) => $errors->first('form.'.$k); @endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
    <nav aria-label="{{ __('Districts') }}" class="grid gap-3">
        <x-ui.search id="dist-search" :label="__('Find a district')" wire:model.live.debounce.300ms="search" />
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($districts as $d)
                <button type="button" wire:key="d-{{ $d->id }}" wire:click="open({{ $d->id }})" @if ($editing === $d->id) aria-current="true" @endif
                        class="flex w-full cursor-pointer items-baseline gap-2 border-b border-border-soft px-3.5 py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                    <span class="flex-1 font-semibold">{{ $d->name }}</span>
                    <span class="text-[13px] text-muted-foreground">{{ $d->region?->label() }}@if ($d->minerals_count) · {{ $d->minerals_count }} {{ Str::plural('mineral', $d->minerals_count) }}@endif</span>
                </button>
            @empty
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('No district matches.') }}</p>
            @endforelse
        </div>
    </nav>
    <div class="min-w-0">
        @if (! $district)
            <x-ui.empty icon="map-pin" :title="__('Districts')">{{ __('Districts come from the official list. Correct a name, region, web address or map point here. Which minerals are recorded in a district is set in Atlas content.') }}</x-ui.empty>
        @else
            <x-ui.card :title="$district->name">
                <p class="-mt-1 mb-4 text-sm text-muted-foreground"><a href="{{ route('districts.show', $district->slug) }}" target="_blank">{{ __('Open the district page') }}</a> {{ __('· :minerals_count :value recorded', ['minerals_count' => $district->minerals_count, 'value' => Str::plural('mineral', $district->minerals_count)]) }}</p>
                <form wire:submit="save" class="grid gap-5" novalidate>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('Name')" for="di-name" :error="$err('name')"><x-ui.input id="di-name" wire:model="form.name" maxlength="80" /></x-ui.field>
                        <x-ui.field :label="__('Region')" for="di-region" :error="$err('region')"><x-ui.select id="di-region" wire:model="form.region" :options="collect(App\Enums\Region::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" /></x-ui.field>
                    </div>
                    <x-ui.field :label="__('Web address')" for="di-slug" :error="$err('slug')" :hint="'The page is at /districts/'.$form['slug'].__('. Changing it breaks links people saved.')">
                        <x-ui.input id="di-slug" wire:model="form.slug" maxlength="80" />
                    </x-ui.field>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('Latitude of the map point')" for="di-lat" :error="$err('latitude')"><x-ui.input id="di-lat" wire:model="form.latitude" inputmode="decimal" /></x-ui.field>
                        <x-ui.field :label="__('Longitude')" for="di-lng" :error="$err('longitude')"><x-ui.input id="di-lng" wire:model="form.longitude" inputmode="decimal" /></x-ui.field>
                    </div>
                    <p class="text-sm text-muted-foreground">{{ __('The map point marks the district, roughly at its centre: never a deposit or a licence.') }}</p>
                    <div><x-ui.button type="submit">{{ __('Save') }}</x-ui.button></div>
                </form>
            </x-ui.card>
        @endif
    </div>
</div>
