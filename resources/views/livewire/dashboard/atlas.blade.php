@php
    $editable = $creating ? $can['create'] : ($mineral && $can['update']);
    $err = fn ($k) => $errors->first('form.'.$k);
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[280px_minmax(0,1fr)]">
    {{-- The minerals: pick one to edit. --}}
    <nav aria-label="{{ __('Minerals') }}" class="grid gap-3">
        <div class="flex gap-2">
            <div class="min-w-0 flex-1"><x-ui.search id="atlas-search" :label="__('Find a mineral')" wire:model.live.debounce.300ms="search" /></div>
            @if ($can['create'])
                <x-ui.button variant="default" class="flex-none" wire:click="create" :aria-label="__('Add a mineral')"><x-ui.icon name="plus" /></x-ui.button>
            @endif
        </div>
        <ul class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($minerals as $m)
                <li wire:key="m-{{ $m->id }}" class="border-b border-border-soft last:border-0">
                    <button type="button" wire:click="$set('slug', '{{ $m->slug }}')" @if (! $creating && $m->slug === $slug) aria-current="true" @endif
                            class="flex w-full cursor-pointer items-baseline gap-2 px-3.5 py-2.5 text-left text-[15px] hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:font-bold aria-[current=true]:shadow-[inset_3px_0_0_var(--apx-cta)]">
                        <span class="min-w-0 flex-1 truncate">{{ $m->name }}</span>
                        @unless ($m->published) <x-ui.badge variant="outline">{{ __('Hidden') }}</x-ui.badge> @endunless
                        <span class="flex-none text-[13px] font-normal text-muted-foreground">{{ $m->group?->name }}</span>
                    </button>
                </li>
            @empty
                <li class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('No mineral matches “:search”.', ['search' => $search]) }}</li>
            @endforelse
        </ul>
        <a href="{{ route('dashboard.geology') }}" wire:navigate class="flex min-h-11 items-center gap-2 rounded border border-border bg-card px-3.5 text-sm font-semibold shadow-panel hover:bg-card-head"><x-ui.icon name="map" class="size-4 text-muted-foreground" /> {{ __('Geology on the map') }}</a>
        <p class="text-sm text-muted-foreground">{{ __(':count :value. Groups are the tabs on the', ['count' => $minerals->count(), 'value' => Str::plural('mineral', $minerals->count())]) }} <a href="{{ route('atlas.index') }}">{{ __('public atlas') }}</a>.</p>
    </nav>

    @if ($creating || $mineral)
        <x-ui.card :title="$creating ? __('Add a mineral') : $mineral->name" wire:key="editor-{{ $creating ? 'new' : $mineral->id }}">
            @if ($mineral)
                <x-slot:heading>
                    <span class="flex-1"></span>
                    @if ($mineral->published)
                        <a href="{{ route('atlas.show', $mineral->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm">{{ __('View page') }} <x-ui.icon name="external-link" class="size-3.5" /></a>
                    @endif
                </x-slot:heading>
                <p class="text-sm text-muted-foreground">
                    {{ __('Address /atlas/:slug. Last changed :apx_date_time:value. :value2', ['slug' => $mineral->slug, 'apx_date_time' => $mineral->updated_at->apxDateTime(), 'value' => $mineral->editor ? ' by '.$mineral->editor->name : '', 'value2' => $mineral->listings_count ? __('Tagged on ').$mineral->listings_count.' '.Str::plural('listing', $mineral->listings_count).'.' : '']) }}
                </p>
            @endif
            @unless ($editable)
                <x-ui.alert variant="info" class="mt-4">{{ __('You can see atlas content. Changing it needs the permission “Update atlas content”.') }}</x-ui.alert>
            @endunless

            <form wire:submit="save" class="mt-5 grid gap-5" novalidate>
                <fieldset @disabled(! $editable) class="grid gap-5">
                    <legend class="sr-only">{{ __('Atlas content') }}</legend>

                    <div class="grid gap-5 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                        <x-ui.field :label="__('Name')" for="at-name" :error="$err('name')" :hint="__('As it reads on the atlas, e.g. Tin (cassiterite).')">
                            <x-ui.input id="at-name" wire:model="form.name" maxlength="100" :invalid="(bool) $err('name')" />
                        </x-ui.field>
                        <x-ui.field :label="__('Formula or symbol')" for="at-formula" :error="$err('formula')" :hint="__('Optional. Use subscripts: SnO₂.')">
                            <x-ui.input id="at-formula" wire:model="form.formula" maxlength="60" class="font-mono" />
                        </x-ui.field>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('Group')" for="at-group" :error="$err('mineral_group_id')">
                            <x-ui.select id="at-group" wire:model="form.mineral_group_id" :options="['' => __('Choose a group')] + $groups" :invalid="(bool) $err('mineral_group_id')" />
                        </x-ui.field>
                        <x-ui.field :label="__('Stage')" for="at-stage" :error="$err('stage')" :hint="__('Shown as a badge next to the name.')">
                            <x-ui.select id="at-stage" wire:model="form.stage" :options="App\Models\Mineral::STAGES" />
                        </x-ui.field>
                    </div>

                    <x-ui.field :label="__('Stated resource')" for="at-resource" :error="$err('resource')" :hint="__('Tonnage and grade, e.g. 6.5 Mt @ 1.77% Cu. Leave empty while none is stated.')">
                        <x-ui.input id="at-resource" wire:model="form.resource" maxlength="255" class="font-mono" :invalid="(bool) $err('resource')" />
                    </x-ui.field>

                    <x-ui.field :label="__('Source')" for="at-source" :error="$err('source')" :hint="__('The report, author and year the figures come from (FR-21). Shown under the stated resource.')">
                        <x-ui.input id="at-source" wire:model="form.source" maxlength="500" :invalid="(bool) $err('source')" />
                    </x-ui.field>

                    <x-ui.field :label="__('About')" for="at-summary" :error="$err('summary')" :hint="__('Optional. A few paragraphs for the mineral page; leave a blank line between paragraphs.')">
                        <x-ui.textarea id="at-summary" wire:model="form.summary" rows="6" maxlength="5000" :invalid="(bool) $err('summary')" />
                    </x-ui.field>

                    {{-- Districts: tick each one; ticked ones sort first. --}}
                    <div x-data="{ q: '' }" role="group" aria-labelledby="at-districts-label">
                        <div class="mb-1.5 flex flex-wrap items-baseline gap-x-3">
                            <span id="at-districts-label" class="font-semibold">{{ __('Districts where it occurs') }}</span>
                            <span class="text-sm text-muted-foreground" x-text="$wire.form.districts.length + ' chosen'">{{ __(':value chosen', ['value' => count($form['districts'])]) }}</span>
                        </div>
                        <input type="search" x-model="q" placeholder="{{ __('Filter districts') }}" aria-label="{{ __('Filter districts') }}"
                               class="mb-2 h-9 w-full max-w-72 rounded border border-input bg-card px-2.5 text-[15px] focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20">
                        <ul class="grid max-h-64 gap-x-4 overflow-y-auto rounded border border-border px-3 py-1 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach (collect($districts)->sortBy(fn ($name, $id) => (in_array((string) $id, $form['districts'], true) ? '0' : '1').$name) as $id => $d)
                                <li wire:key="d-{{ $id }}" x-show="! q || @js(mb_strtolower($d)).includes(q.toLowerCase())">
                                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-[15px]">
                                        <input type="checkbox" value="{{ $id }}" wire:model="form.districts" class="size-[18px] accent-primary"> {{ $d }}
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                        @if ($e = $errors->first('form.districts*')) <p class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $e }}</p> @endif
                    </div>

                    <x-ui.field :label="__('Built-in specimen photo')" for="at-specimen" :hint="__('Used when no photo is uploaded. Credited to its photographer on the page.')">
                        <x-ui.select id="at-specimen" wire:model="form.specimen" :options="['' => __('None')] + $specimens" class="max-w-md" />
                    </x-ui.field>

                    <label class="inline-flex min-h-11 w-fit cursor-pointer items-center gap-3 text-[15px]">
                        <input type="checkbox" wire:model="form.published" class="size-5 accent-primary">
                        <span><b class="font-semibold">{{ __('Show on the public atlas') }}</b> <span class="block text-sm text-muted-foreground">{{ __('Hidden minerals stay available as listing tags.') }}</span></span>
                    </label>
                </fieldset>

                @if ($editable)
                    <div class="flex flex-wrap items-center gap-2 border-t border-border pt-5">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $creating ? __('Add to the atlas') : __('Save changes') }}</x-ui.button>
                        @if ($creating)
                            <x-ui.button variant="ghost" wire:click="cancelCreate">{{ __('Cancel') }}</x-ui.button>
                        @endif
                        <span class="flex-1"></span>
                        @if ($mineral && $can['delete'])
                            <x-ui.button variant="ghost-danger" wire:click="delete" :disabled="$mineral->listings_count > 0"
                                         :title="$mineral->listings_count ? __('Listings are tagged with it. Hide it instead.') : null"
                                         wire:confirm="Remove {{ $mineral->name }} from the atlas for good? Its page goes away. This cannot be undone.">
                                <x-ui.icon name="trash-2" /> {{ __('Remove') }}
                            </x-ui.button>
                        @endif
                    </div>
                @endif
            </form>

            @if ($mineral)
                @php $photoUrl = $mineral->photoUrl(); @endphp
                <section class="mt-6 grid gap-3 border-t border-border pt-5" aria-labelledby="at-photo-h">
                    <div>
                        <h3 id="at-photo-h" class="font-semibold">{{ __('Photo') }}</h3>
                        <p class="text-sm text-muted-foreground">{{ __('Shown on the mineral page instead of the specimen photo. Square, at least 400 × 400 pixels; stored as WebP.') }}</p>
                    </div>
                    @if ($photoUrl)
                        <div class="flex flex-wrap items-center gap-4">
                            <img src="{{ $photoUrl }}" alt="{{ __('Current photo of :name', ['name' => $mineral->name]) }}" class="size-28 rounded border border-border object-cover">
                            @if ($can['update']) <x-ui.button size="sm" variant="ghost-danger" wire:click="removePhoto" wire:confirm="Remove the photo of {{ $mineral->name }}?">{{ __('Remove photo') }}</x-ui.button> @endif
                        </div>
                    @endif
                    @if ($can['update'])
                        <x-ui.image-upload model="photo" :multiple="false" aspect="1:1" :max="1600" :min="[400, 400]" id="at-photo"
                                           :label="$photoUrl ? __('Replace photo') : __('Add a photo')" :hint="__('Or drop it here. You can crop it first.')" />
                        @error('photo') <p class="text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                    @endif
                </section>

                @php $model = $mineral->modelFile(); @endphp
                <section class="mt-6 grid gap-3 border-t border-border pt-5" aria-labelledby="at-model-h">
                    <div>
                        <h3 id="at-model-h" class="font-semibold">{{ __('3D model') }}</h3>
                        <p class="text-sm text-muted-foreground">{{ __('Optional. Visitors can turn it on the mineral page; it downloads only when they press "View in 3D".') }}</p>
                    </div>
                    @if ($model)
                        <x-ui.model-viewer wire:key="mm-{{ $mineral->id }}-{{ md5($model['url']) }}" :src="$model['url']" :label="$mineral->name" :size="$model['size']" class="max-w-[480px]" />
                        @if ($can['update']) <div><x-ui.button size="sm" variant="ghost-danger" wire:click="removeModel" wire:confirm="Remove the 3D model of {{ $mineral->name }}?">{{ __('Remove 3D model') }}</x-ui.button></div> @endif
                    @endif
                    @if ($can['update'])
                        <x-ui.field :label="$model ? __('Replace the 3D model') : __('Add a 3D model')" for="at-model" :error="$errors->first('model3d')"
                                    :hint="__('One .glb file (binary glTF 2.0) up to ').setting('uploads.model_mb').__(' MB, with textures included. Compressed (Draco) files do not work yet.')">
                            <input id="at-model" type="file" wire:model="model3d" accept=".glb,model/gltf-binary" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                        </x-ui.field>
                        <p wire:loading wire:target="model3d" class="text-sm text-muted-foreground" role="status">{{ __('Uploading and checking the model…') }}</p>
                    @endif
                </section>
            @endif
        </x-ui.card>
    @else
        <x-ui.empty icon="gem" :title="__('No minerals yet')">
            @if ($can['create']) <x-ui.button wire:click="create">{{ __('Add a mineral') }}</x-ui.button> @endif
        </x-ui.empty>
    @endif
</div>
