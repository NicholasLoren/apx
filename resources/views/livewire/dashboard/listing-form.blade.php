@php
    use App\Enums\ListingIntent;
    use App\Models\Listing;
    $status = $listing?->status;
@endphp

<div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
    <form wire:submit="save" class="grid gap-6" novalidate>
        @if ($notice)
            <x-ui.alert variant="success" role="status" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
        @endif
        @error('listing') <x-ui.alert variant="danger" role="alert">{{ $message }}</x-ui.alert> @enderror
        @if ($errors->any() && ! $errors->has('listing'))
            <x-ui.alert variant="danger" role="alert" :title="__('Fix ').($errors->count() === 1 ? __('one thing') : $errors->count().' things').__(' before saving')" wire:key="errsum-{{ $errors->count() }}">
                <ul class="mt-1 list-disc pl-5">
                    @foreach (array_unique($errors->all()) as $message) <li>{{ $message }}</li> @endforeach
                </ul>
            </x-ui.alert>
        @endif
        @if ($status === App\Enums\ListingStatus::Rejected && $listing->rejection_reason)
            <x-ui.alert variant="danger" :title="__('Our moderators asked for changes')">{{ $listing->rejection_reason }}</x-ui.alert>
        @endif
        @unless ($editable)
            <x-ui.alert variant="info">{{ __('This listing is :value. To change it, take it back to draft first: it stops being public until moderators approve it again.', ['value' => strtolower($status->label())]) }}
                <x-ui.button size="sm" variant="default" class="mt-3" wire:click="withdraw" wire:confirm="Take this listing back to draft? It will not be public until it is approved again.">{{ __('Back to draft and edit') }}</x-ui.button>
            </x-ui.alert>
        @endunless

        <fieldset @disabled(! $editable) class="grid gap-6">
            <x-ui.card :title="__('What you are listing')">
                <div class="grid gap-5">
                    <fieldset>
                        <legend class="text-[15px] font-semibold">{{ __('Type') }}</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-3 lg:grid-cols-5">
                            @foreach ($types as $slug => $name)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded border border-border px-3 py-2.5 text-[15px] has-checked:border-link has-checked:bg-link/5 has-checked:font-semibold">
                                    <input type="radio" value="{{ $slug }}" wire:model.live="type" class="size-4 accent-link"> {{ $name }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <x-ui.field :label="__('Title')" for="l-title" :hint="__('What and how much, e.g. “Cassiterite tailings, 120 t”.')" :error="$errors->first('title')">
                        <x-ui.input id="l-title" wire:model.live.blur="title" maxlength="120" :invalid="$errors->has('title')" aria-describedby="l-title-hint l-title-error" />
                    </x-ui.field>
                    <fieldset>
                        <legend class="text-[15px] font-semibold">{{ __('You are offering it') }}</legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (ListingIntent::cases() as $intent)
                                <label class="flex cursor-pointer items-center gap-2 rounded border border-border px-3 py-2 text-[15px] has-checked:border-link has-checked:bg-link/5">
                                    <input type="checkbox" value="{{ $intent->value }}" wire:model.live="intents" class="size-4 accent-link"> {{ $intent->label() }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Details')">
                <div class="grid gap-5">
                    <x-ui.field :label="__('Description')" for="l-body" :hint="__('Where it is, how it was measured, access, licences, condition. At least 80 characters.')" :error="$errors->first('body')">
                        <x-ui.textarea id="l-body" wire:model.live.blur="body" rows="7" maxlength="10000" aria-describedby="l-body-hint l-body-error" />
                    </x-ui.field>
                    @if ($type !== 'equipment')
                        <fieldset>
                            <legend class="text-[15px] font-semibold">{{ __('Minerals') }} <span class="font-normal text-muted-foreground">{{ __('(up to 6)') }}</span></legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($allMinerals as $m)
                                    <label class="flex cursor-pointer items-center gap-2 rounded-full border border-border px-3 py-1.5 text-sm has-checked:border-link has-checked:bg-link/10 has-checked:font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring">
                                        <input type="checkbox" value="{{ $m->slug }}" wire:model.live="minerals" class="sr-only"> {{ $m->name }}
                                    </label>
                                @endforeach
                            </div>
                            @error('minerals') <p class="mt-2 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        </fieldset>
                    @endif
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('District')" for="l-district" :error="$errors->first('district')">
                            <x-ui.select id="l-district" wire:model.live="district" :placeholder="__('Choose the district')">
                                @foreach ($districts as $region => $list)
                                    <optgroup label="{{ $region }}">
                                        @foreach ($list as $d) <option value="{{ $d->slug }}">{{ $d->name }}</option> @endforeach
                                    </optgroup>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                        @foreach ($fields as $key => $field)
                            @php [$label, $input, $hint] = $field; @endphp
                            <x-ui.field :label="$label" for="l-spec-{{ $key }}" :hint="$hint" :error="$errors->first('specs.'.$key)">
                                @if ($input === 'number')
                                    <x-ui.number-input id="l-spec-{{ $key }}" wire:model.live.blur="specs.{{ $key }}" :decimals="$key === 'year' ? 0 : 2" :grouping="$key !== 'year'" :invalid="$errors->has('specs.'.$key)" />
                                @elseif ($input === 'select')
                                    <x-ui.select id="l-spec-{{ $key }}" wire:model.live="specs.{{ $key }}" :placeholder="__('Choose')" :options="App\Models\Listing::fieldOptions($field)" :invalid="$errors->has('specs.'.$key)" />
                                @elseif ($input === 'date')
                                    <x-ui.input type="date" id="l-spec-{{ $key }}" wire:model.live.blur="specs.{{ $key }}" max="{{ now()->toDateString() }}" :invalid="$errors->has('specs.'.$key)" />
                                @else
                                    <x-ui.input id="l-spec-{{ $key }}" wire:model.live.blur="specs.{{ $key }}" :invalid="$errors->has('specs.'.$key)" />
                                @endif
                            </x-ui.field>
                        @endforeach
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Price')">
                <div class="flex flex-wrap gap-2">
                    @foreach (['fixed' => 'Set a price', 'offers' => 'Invite offers'] as $mode => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded border border-border px-3 py-2 text-[15px] has-checked:border-link has-checked:bg-link/5 has-checked:font-semibold">
                            <input type="radio" value="{{ $mode }}" wire:model.live="priceMode" class="size-4 accent-link"> {{ $label }}
                        </label>
                    @endforeach
                </div>
                @if ($priceMode === 'fixed')
                    <div class="mt-4 grid gap-4 sm:grid-cols-[120px_1fr_180px]">
                        <x-ui.field :label="__('Currency')" for="l-currency">
                            @php $offered = array_values(array_unique([...setting('formats.currencies'), ...($listing?->currency ? [$listing->currency] : [])])); @endphp
                            <x-ui.select id="l-currency" wire:model.live="currency" :options="array_combine($offered, $offered)" />
                        </x-ui.field>
                        <x-ui.field :label="__('Amount')" for="l-amount" :error="$errors->first('amount')">
                            <x-ui.money-input id="l-amount" wire:model.live.blur="amount" :currency="$currency" :invalid="$errors->has('amount')" />
                        </x-ui.field>
                        <x-ui.field :label="__('Unit')" for="l-unit">
                            <x-ui.select id="l-unit" wire:model="unit" :options="$units" />
                        </x-ui.field>
                    </div>
                    @if ($orderable)
                        <div class="mt-3"><x-ui.checkbox id="l-negotiable" wire:model="negotiable" :label="__('Open to negotiation')" :description="__('Buyers can propose a different price when they order.')" /></div>
                    @endif
                @else
                    @if ($orderable)
                        <div class="mt-4 grid gap-4 sm:grid-cols-[120px_180px]">
                            <x-ui.field :label="__('Currency')" for="l-currency-o">
                                @php $offered = array_values(array_unique([...setting('formats.currencies'), ...($listing?->currency ? [$listing->currency] : [])])); @endphp
                                <x-ui.select id="l-currency-o" wire:model.live="currency" :options="array_combine($offered, $offered)" />
                            </x-ui.field>
                            <x-ui.field :label="__('Unit')" for="l-unit-o">
                                <x-ui.select id="l-unit-o" wire:model.live="unit" :options="$units" />
                            </x-ui.field>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">{{ __('Buyers see "Offers" and propose a price per :unit when they order, or ask in an enquiry.', ['unit' => $unit]) }}</p>
                    @else
                        <p class="mt-3 text-sm text-muted-foreground">{{ __('Buyers see "Offers" and send you their price through an enquiry.') }}</p>
                    @endif
                @endif
            </x-ui.card>

            @if ($orderable)
                <x-ui.card :title="__('Trading terms')" :description="__('Buyers order within these terms on the exchange, and you agree the final terms with them in the order.')">
                    <div class="grid gap-5">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <x-ui.field :label="__('Available (:unit)', ['unit' => $unit])" for="l-qty" :hint="__('Leave empty if not limited.')" :error="$errors->first('quantity')">
                                <x-ui.number-input id="l-qty" wire:model.live.blur="quantity" :decimals="3" :invalid="$errors->has('quantity')" />
                            </x-ui.field>
                            <x-ui.field :label="__('Smallest order (:unit)', ['unit' => $unit])" for="l-min" :error="$errors->first('minOrder')">
                                <x-ui.number-input id="l-min" wire:model.live.blur="minOrder" :decimals="3" :invalid="$errors->has('minOrder')" />
                            </x-ui.field>
                            <x-ui.field :label="__('Largest order (:unit)', ['unit' => $unit])" for="l-max" :error="$errors->first('maxOrder')">
                                <x-ui.number-input id="l-max" wire:model.live.blur="maxOrder" :decimals="3" :invalid="$errors->has('maxOrder')" />
                            </x-ui.field>
                        </div>
                        <fieldset>
                            <legend class="text-[15px] font-semibold">{{ __('Payment methods you accept') }}</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($paymentOptions as $slug => $name)
                                    <label class="flex cursor-pointer items-center gap-2 rounded-full border border-border px-3 py-1.5 text-sm has-checked:border-link has-checked:bg-link/10 has-checked:font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring">
                                        <input type="checkbox" value="{{ $slug }}" wire:model="paymentMethods" class="sr-only"> {{ $name }}
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-2 text-sm text-muted-foreground">{{ __('For now buyer and seller arrange payment between them. Payment through :value comes later.', ['value' => config('app.name')]) }}</p>
                            @error('paymentMethods.*') <p class="mt-2 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        </fieldset>
                        <fieldset>
                            <legend class="text-[15px] font-semibold">{{ __('How it changes hands') }}</legend>
                            <div class="mt-2 grid gap-1 sm:grid-cols-3">
                                @foreach (array_map('__', App\Models\Listing::FULFILMENT) as $slug => $name)
                                    <x-ui.checkbox :id="'l-ful-'.$slug" :value="$slug" wire:model="fulfilment" :label="$name" />
                                @endforeach
                            </div>
                        </fieldset>
                        <x-ui.field :label="__('Delivery, collection or inspection details')" for="l-ful-note" :hint="__('Optional. Where, when and who pays for transport.')" :error="$errors->first('fulfilmentNote')">
                            <x-ui.textarea id="l-ful-note" wire:model.live.blur="fulfilmentNote" rows="3" maxlength="500" />
                        </x-ui.field>
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Photos, video and 3D')">
                <p class="text-sm text-muted-foreground">{{ __('Up to :photos_max photos (JPEG, PNG or WebP, at least :photo_min_width × :photo_min_height, :photo_mb MB each), saved as optimised WebP. You can crop and adjust each one as you add it. The first is the cover. One MP4 video up to :video_mb MB, and one 3D model (.glb).', ['photos_max' => setting('uploads.photos_max'), 'photo_min_width' => setting('uploads.photo_min_width'), 'photo_min_height' => setting('uploads.photo_min_height'), 'photo_mb' => setting('uploads.photo_mb'), 'video_mb' => setting('uploads.video_mb')]) }}</p>
                @php $images = $listing?->getMedia('images') ?? collect(); @endphp
                @if ($images->isNotEmpty() || $photos)
                    <ul class="mt-4 grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-3">
                        @foreach ($images as $img)
                            <li wire:key="img-{{ $img->id }}" class="group relative overflow-hidden rounded border border-border bg-card-head">
                                <img src="{{ $img->getUrl('card') }}" alt="{{ $img->name }}" class="aspect-[4/3] w-full object-cover" loading="lazy">
                                @if ($loop->first) <x-ui.badge variant="primary" class="absolute top-1.5 left-1.5">{{ __('Cover') }}</x-ui.badge> @endif
                                @if ($editable)
                                    <span class="absolute right-1.5 bottom-1.5 flex gap-1">
                                        @unless ($loop->first)
                                            <button type="button" wire:click="makeCover({{ $img->id }})" class="cursor-pointer rounded bg-black/70 px-2 py-1 text-xs font-semibold text-white" aria-label="{{ __('Make :name the cover', ['name' => $img->name]) }}">{{ __('Cover') }}</button>
                                        @endunless
                                        <button type="button" wire:click="removeMedia({{ $img->id }})" class="cursor-pointer rounded bg-black/70 p-1 text-white" aria-label="{{ __('Remove :name', ['name' => $img->name]) }}"><x-ui.icon name="trash-2" class="size-4" /></button>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                        @foreach ($photos as $i => $photo)
                            <li wire:key="new-{{ $i }}" class="relative overflow-hidden rounded border border-dashed border-link">
                                @if ($photo->isPreviewable()) <img src="{{ $photo->temporaryUrl() }}" alt="" class="aspect-[4/3] w-full object-cover opacity-80"> @endif
                                <x-ui.badge variant="outline" class="absolute top-1.5 left-1.5 bg-card">{{ __('Not saved') }}</x-ui.badge>
                                <button type="button" wire:click="removePending({{ $i }})" class="absolute right-1.5 bottom-1.5 cursor-pointer rounded bg-black/70 p-1 text-white" aria-label="{{ __('Remove this unsaved photo') }}"><x-ui.icon name="trash-2" class="size-4" /></button>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($editable)
                    <x-ui.image-upload model="incoming" :min="[(int) setting('uploads.photo_min_width'), (int) setting('uploads.photo_min_height')]" :max="(int) setting('uploads.photo_max_side')" class="mt-4" />
                    @error('photos') <p class="mt-2 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                    @foreach ($errors->get('photos.*') as $messages) <p class="mt-2 text-sm font-semibold text-destructive" role="alert">{{ $messages[0] }}</p> @endforeach
                @endif

                <div class="mt-5 border-t border-border-soft pt-4">
                    @if ($v = $listing?->getFirstMedia('video'))
                        <p class="flex items-center gap-2 text-[15px]"><x-ui.icon name="film" /> {{ $v->file_name }} <span class="text-muted-foreground">({{ $v->human_readable_size }})</span>
                            @if ($editable) <x-ui.button size="sm" variant="ghost-danger" class="ml-auto" wire:click="removeMedia({{ $v->id }})">{{ __('Remove') }}</x-ui.button> @endif</p>
                    @elseif ($editable)
                        <x-ui.field :label="__('Video (optional)')" for="l-video" :error="$errors->first('video')">
                            <input id="l-video" type="file" wire:model="video" accept="video/mp4" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                        </x-ui.field>
                    @endif
                </div>

                <div class="mt-5 border-t border-border-soft pt-4">
                    @if ($m = $listing?->getFirstMedia('model'))
                        <p class="mb-2 flex items-center gap-2 text-[15px]"><x-ui.icon name="box" /> {{ __('3D model: :name.glb', ['name' => $m->name]) }} <span class="text-muted-foreground">({{ $m->human_readable_size }})</span>
                            @if ($editable) <x-ui.button size="sm" variant="ghost-danger" class="ml-auto" wire:click="removeMedia({{ $m->id }})">{{ __('Remove') }}</x-ui.button> @endif</p>
                        <x-ui.model-viewer wire:key="model-{{ $m->id }}" :src="$m->getUrl()" :label="$listing->title" :size="$m->human_readable_size" class="max-w-[480px]" />
                    @elseif ($editable)
                        <x-ui.field :label="__('3D model (optional)')" for="l-model" :error="$errors->first('model3d')"
                                    :hint="__('One .glb file (binary glTF 2.0) up to ').setting('uploads.model_mb').__(' MB, with textures included. Scans from a phone app or exports from Blender work; compressed (Draco) files do not yet.')">
                            <input id="l-model" type="file" wire:model="model3d" accept=".glb,model/gltf-binary" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                        </x-ui.field>
                        <p wire:loading wire:target="model3d" class="mt-1.5 text-sm text-muted-foreground" role="status">{{ __('Uploading and checking the model…') }}</p>
                        @if ($model3d && ! $errors->has('model3d')) <p class="mt-1.5 flex items-center gap-1.5 text-sm text-up"><x-ui.icon name="check" class="size-4" /> {{ __(':client_original_name is ready. It is saved with the listing.', ['client_original_name' => $model3d->getClientOriginalName()]) }}</p> @endif
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Reports')">
                <p class="text-sm text-muted-foreground">{{ __('Assay results, survey reports, licences: PDF, up to :document_mb MB each. Reports marked sensitive are shown only to signed-in visitors who accept your terms.', ['document_mb' => setting('uploads.document_mb')]) }}</p>
                @if ($requiredDocuments)
                    <p class="mt-2 text-sm"><b>{{ __('Needed before you can submit:') }}</b> {{ collect($requiredDocuments)->map(fn ($k) => $documentKinds[$k] ?? $k)->join(', ', ' and ') }}.</p>
                @endif
                @php $docs = $listing?->getMedia('documents') ?? collect(); @endphp
                @if ($docs->isNotEmpty())
                    <ul class="mt-4 divide-y divide-border-soft rounded border border-border">
                        @foreach ($docs as $doc)
                            <li wire:key="doc-{{ $doc->id }}" class="flex flex-wrap items-center gap-3 px-3 py-2.5 text-[15px]">
                                <x-ui.icon name="file-text" class="text-muted-foreground" />
                                <span class="min-w-0 flex-1 truncate">{{ __(':name.pdf', ['name' => $doc->name]) }} <span class="text-sm text-muted-foreground">{{ $doc->human_readable_size }}</span></span>
                                <select aria-label="{{ __('What :name is', ['name' => $doc->name]) }}" @disabled(! $editable) wire:change="setDocumentKind({{ $doc->id }}, $event.target.value)" class="h-9 rounded border border-input bg-card px-2 text-sm">
                                    @foreach ($documentKinds as $k => $n) <option value="{{ $k }}" @selected($doc->getCustomProperty('kind', 'other') === $k)>{{ $n }}</option> @endforeach
                                </select>
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" @checked($doc->getCustomProperty('sensitive')) @disabled(! $editable) wire:click="toggleSensitive({{ $doc->id }})" class="size-4 accent-link"> {{ __('Sensitive') }}</label>
                                @if ($editable) <x-ui.button size="sm" variant="ghost-danger" wire:click="removeMedia({{ $doc->id }})">{{ __('Remove') }}</x-ui.button> @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($editable)
                    <div class="mt-4 grid gap-3">
                        <x-ui.field :label="__('What you are adding')" for="doc-kind"><x-ui.select id="doc-kind" wire:model="documentKind" :options="$documentKinds" /></x-ui.field>
                        <input type="file" wire:model="documents" multiple accept="application/pdf" aria-label="{{ __('Add PDF reports') }}" class="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="documentsSensitive" class="size-4 accent-link"> {{ __('Mark these reports sensitive') }}</label>
                        @foreach ($errors->get('documents*') as $messages) <p class="text-sm font-semibold text-destructive" role="alert">{{ $messages[0] }}</p> @endforeach
                    </div>
                @endif
            </x-ui.card>
        </fieldset>
    </form>

    <aside class="grid gap-4 xl:sticky xl:top-20">
        <x-ui.card :title="$listing ? __('Status') : __('New listing')">
            @if ($status)
                <p class="flex items-center gap-2"><x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
                    @if ($status === App\Enums\ListingStatus::Approved) <a href="{{ route('marketplace.show', $listing->slug) }}" class="text-sm">{{ __('View public page') }}</a> @endif</p>
            @endif
            @if ($listing?->isPublic() && $listing->isOrderableType())
                {{-- FR-48: pausing keeps the listing public but stops new orders. --}}
                <div class="mt-3 rounded border border-border-soft bg-card-head p-3 text-sm">
                    @if ($listing->paused_at)
                        <p><b>{{ __('Paused') }}</b> {{ __('since :apx_date: no new orders.', ['apx_date' => $listing->paused_at->apxDate()]) }}</p>
                        <x-ui.button size="sm" variant="default" class="mt-2" wire:click="resume">{{ __('Take orders again') }}</x-ui.button>
                    @else
                        <p>{{ $listing->takesOrders() ? __('Taking orders on the exchange.') : __('Not taking orders: add how buyers can pay, then resubmit.') }}</p>
                        <x-ui.button size="sm" variant="default" class="mt-2" wire:click="pause">{{ __('Pause new orders') }}</x-ui.button>
                    @endif
                </div>
            @endif
            @if ($editable)
                <p wire:dirty class="mt-3 flex items-center gap-2 text-sm font-semibold text-claim"><span class="size-2 rounded-full bg-claim"></span> {{ __('Unsaved changes') }}</p>
                @if ($missing)
                    <p class="mt-3 text-sm font-semibold">{{ __('Before you submit, add:') }}</p>
                    <ul class="mt-1.5 space-y-1 text-sm text-muted-foreground">
                        @foreach ($missing as $m) <li class="flex gap-2"><x-ui.icon name="circle" class="mt-0.5 size-3.5 flex-none" /> {{ ucfirst($m) }}</li> @endforeach
                    </ul>
                @else
                    <p class="mt-3 flex items-center gap-2 text-sm text-up"><x-ui.icon name="circle-check" /> {{ __('Ready to submit') }}</p>
                @endif
                <div class="mt-4 grid gap-2">
                    <x-ui.button wire:click="submit" wire:loading.attr="disabled" wire:target="submit,save,incoming,video,model3d,documents">
                        <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="submit" /> {{ __('Submit for review') }}
                    </x-ui.button>
                    <x-ui.button variant="default" wire:click="save" wire:loading.attr="disabled" wire:target="submit,save,incoming,video,model3d,documents">{{ __('Save draft') }}</x-ui.button>
                </div>
                <p class="mt-3 text-xs text-muted-foreground">{{ __('Moderators check every listing before it goes public, usually within one working day.') }}</p>
            @endif
        </x-ui.card>

        @if ($listing)
            <x-ui.card :title="__('Enquiries')" flush>
                @forelse ($inquiries as $q)
                    <div class="border-b border-border-soft px-[15px] py-3 last:border-0">
                        <p class="flex items-baseline gap-2 text-[15px]"><span class="font-semibold">{{ $q->name }}</span> <span class="ml-auto text-xs text-muted-foreground">{{ $q->created_at->diffForHumans(short: true) }}</span></p>
                        <p class="mt-1 text-sm whitespace-pre-line">{{ $q->body }}</p>
                        <p class="mt-1 text-sm"><a href="mailto:{{ $q->email }}">{{ $q->email }}</a>@if ($q->phone) · <a href="tel:{{ $q->phone }}">{{ App\Support\Format::phone($q->phone) }}</a>@endif</p>
                    </div>
                @empty
                    <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('Buyers\' questions appear here and in your email once the listing is live.') }}</p>
                @endforelse
            </x-ui.card>
        @endif
    </aside>
</div>
