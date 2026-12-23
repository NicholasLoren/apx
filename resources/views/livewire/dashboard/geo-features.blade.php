@php $err = fn ($k) => $errors->first('form.'.$k); $fileClass = 'block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold'; @endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_420px]">
    <div class="grid min-w-0 gap-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
                @foreach (['all' => __('All'), 'occurrence' => __('Occurrences'), 'deposit' => __('Deposits')] as $key => $label)
                    <button type="button" wire:click="$set('layer', '{{ $key }}')" aria-pressed="{{ $layer === $key ? 'true' : 'false' }}"
                            class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                        {{ $label }} <span class="font-normal">{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</span></button>
                @endforeach
            </div>
            <x-ui.search id="geo-search" class="w-full sm:w-64" :label="__('Find a point')" wire:model.live.debounce.300ms="search" />
        </div>

        <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
            @forelse ($features as $f)
                <button type="button" wire:key="gf-{{ $f->id }}" wire:click="open({{ $f->id }})" @if ($editing === $f->id) aria-current="true" @endif
                        class="grid w-full cursor-pointer gap-0.5 border-b border-border-soft px-[15px] py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                    <span class="flex flex-wrap items-center gap-2"><b>{{ $f->name }}</b>
                        <x-ui.badge :variant="$f->layer === 'deposit' ? 'primary' : 'claim'">{{ $f->layer === 'deposit' ? __('Deposit') : __('Occurrence') }}</x-ui.badge>
                        @unless ($f->published) <x-ui.badge variant="outline">{{ __('Hidden') }}</x-ui.badge> @endunless</span>
                    <span class="text-[13px] text-muted-foreground">{{ collect([$f->mineral?->name ?? $f->commodity, $f->district?->name, $f->source.', '.$f->source_date->apxDate()])->filter()->join(' · ') }}</span>
                </button>
            @empty
                <x-ui.empty icon="map" :title="__('No geology points yet')">
                    {{ __('The map shows only cited points: import DGSM\'s mineral occurrence data or add points one by one, each with its source and date. Until then the map shows districts and the cadastre link.') }}
                </x-ui.empty>
            @endforelse
        </div>
        {{ $features->links() }}
    </div>

    <div class="grid gap-6">
        @if ($editing || $creating)
            <x-ui.card :title="$creating ? __('New point') : $form['name']">
                <form wire:submit="save" class="grid gap-4" novalidate>
                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-sm font-semibold">{{ __('Layer') }}</legend>
                        <div class="flex flex-wrap gap-4">
                            @foreach (App\Models\GeoFeature::LAYERS as $key => $label)
                                <x-ui.radio id="geo-layer-{{ $key }}" name="geo-layer" value="{{ $key }}" wire:model="form.layer" :label="__($label)" :disabled="! $canEdit" />
                            @endforeach
                        </div>
                    </fieldset>
                    <x-ui.field :label="__('Name')" for="gf-name" :error="$err('name')"><x-ui.input id="gf-name" wire:model="form.name" maxlength="160" :disabled="! $canEdit" /></x-ui.field>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field :label="__('Mineral')" for="gf-mineral" :error="$err('mineral_id')"><x-ui.select id="gf-mineral" wire:model="form.mineral_id" :options="$minerals" :placeholder="__('Not in the atlas')" :disabled="! $canEdit" /></x-ui.field>
                        <x-ui.field :label="__('Commodity as the source names it')" for="gf-commodity" :error="$err('commodity')"><x-ui.input id="gf-commodity" wire:model="form.commodity" maxlength="120" :disabled="! $canEdit" /></x-ui.field>
                    </div>
                    <x-ui.field :label="__('District')" for="gf-district" :error="$err('district_id')"><x-ui.select id="gf-district" wire:model="form.district_id" :options="$districts" :placeholder="__('Not given')" :disabled="! $canEdit" /></x-ui.field>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-ui.field :label="__('Type')" for="gf-kind" :error="$err('kind')" :hint="__('e.g. Vein')"><x-ui.input id="gf-kind" wire:model="form.kind" maxlength="120" :disabled="! $canEdit" /></x-ui.field>
                        <x-ui.field :label="__('Grade')" for="gf-grade" :error="$err('grade')"><x-ui.input id="gf-grade" wire:model="form.grade" maxlength="160" :disabled="! $canEdit" /></x-ui.field>
                        <x-ui.field :label="__('Resource')" for="gf-resource" :error="$err('resource')"><x-ui.input id="gf-resource" wire:model="form.resource" maxlength="160" :disabled="! $canEdit" /></x-ui.field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field :label="__('Latitude')" for="gf-lat" :error="$err('latitude')"><x-ui.input id="gf-lat" wire:model="form.latitude" inputmode="decimal" :disabled="! $canEdit" /></x-ui.field>
                        <x-ui.field :label="__('Longitude')" for="gf-lng" :error="$err('longitude')"><x-ui.input id="gf-lng" wire:model="form.longitude" inputmode="decimal" :disabled="! $canEdit" /></x-ui.field>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_170px]">
                        <x-ui.field :label="__('Source')" for="gf-source" :error="$err('source')" :hint="__('Shown with the point.')"><x-ui.input id="gf-source" wire:model="form.source" maxlength="255" :disabled="! $canEdit" /></x-ui.field>
                        <x-ui.field :label="__('Date of the source')" for="gf-date" :error="$err('source_date')"><x-ui.input id="gf-date" type="date" wire:model="form.source_date" :disabled="! $canEdit" /></x-ui.field>
                    </div>
                    <x-ui.checkbox id="gf-published" wire:model="form.published" :label="__('Show on the map')" :disabled="! $canEdit" />
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($canEdit) <x-ui.button type="submit">{{ __('Save') }}</x-ui.button> @endif
                        <x-ui.button type="button" variant="default" wire:click="close">{{ __('Close') }}</x-ui.button>
                        @if ($canEdit && $editing)
                            <x-ui.button type="button" variant="destructive" class="ml-auto" wire:click="delete" wire:confirm="{{ __('Remove this point from the map?') }}">{{ __('Remove') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        @elseif ($canEdit)
            <x-ui.card :title="__('Add points')">
                <p class="text-sm text-muted-foreground">{{ __('Only DGSM data or another cited source: never invented points. Triangles on the map are occurrences, squares are deposits.') }}</p>
                <x-slot:footer><x-ui.button type="button" wire:click="create"><x-ui.icon name="plus" /> {{ __('Add a point') }}</x-ui.button></x-slot:footer>
            </x-ui.card>

            <x-ui.card :title="__('Import a file')">
                <form wire:submit="import" class="grid gap-4" novalidate>
                    <p class="text-sm text-muted-foreground">{{ __('A CSV with the columns layer, name, commodity, district, type, grade, resource, latitude, longitude, source, source_date; or GeoJSON points with the same properties. Rows without a place in Uganda, a source or a date are skipped.') }}</p>
                    <x-ui.field :label="__('File')" for="gf-file" :error="$errors->first('file')">
                        <input id="gf-file" type="file" wire:model="file" accept=".csv,.json,.geojson,text/csv,application/json" class="{{ $fileClass }}">
                    </x-ui.field>
                    <x-ui.field :label="__('Source for rows without one')" for="gf-isource" :error="$errors->first('importSource')"><x-ui.input id="gf-isource" wire:model="importSource" maxlength="255" :placeholder="__('DGSM mineral occurrence database')" /></x-ui.field>
                    <x-ui.field :label="__('Its date')" for="gf-idate" :error="$errors->first('importDate')"><x-ui.input id="gf-idate" type="date" wire:model="importDate" /></x-ui.field>
                    <x-ui.checkbox id="gf-replace" wire:model="replace" :label="__('Replace all points')" :description="__('Removes every point first. Use it when the source publishes a new edition.')" />
                    <div><x-ui.button type="submit" wire:loading.attr="disabled" wire:target="file,import"><x-ui.icon name="upload" /> {{ __('Import') }}</x-ui.button></div>
                    @if ($importErrors)
                        <x-ui.alert variant="warning" :title="__('Rows skipped')">
                            <ul class="list-disc pl-5 text-sm">@foreach ($importErrors as $e) <li>{{ $e }}</li> @endforeach</ul>
                        </x-ui.alert>
                    @endif
                </form>
            </x-ui.card>
        @endif
        <x-ui.card :title="__('Map servers and the cadastre')">
            <p class="text-sm text-muted-foreground">{{ __('Geology and licence-area layers from a map server (WMS), and the link to the official mining cadastre, are set in Settings → Maps and cadastre.') }}</p>
            @can('settings.general')
                <x-slot:footer><x-ui.button variant="default" :href="route('dashboard.settings.group', 'maps')" wire:navigate>{{ __('Open map settings') }}</x-ui.button></x-slot:footer>
            @endcan
        </x-ui.card>
    </div>
</div>
