@php
    $editable = $creating ? $can['create'] : ($mine && $can['update']);
    $err = fn ($k) => $errors->first('form.'.$k);
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
    <nav aria-label="{{ __('Mines') }}" class="grid gap-3">
        <div class="flex gap-2">
            <div class="min-w-0 flex-1"><x-ui.search id="mine-search" :label="__('Find a mine')" wire:model.live.debounce.300ms="search" /></div>
            @if ($can['create'])
                <x-ui.button variant="default" class="flex-none" wire:click="create" :aria-label="__('Add a mine')"><x-ui.icon name="plus" /></x-ui.button>
            @endif
        </div>
        <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['all' => 'All', 'public' => 'Public', 'hidden' => 'Not public'] as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex-1 cursor-pointer rounded-[3px] px-2 py-1.5 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
            @endforeach
        </div>
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($mines as $m)
                <button type="button" wire:key="m-{{ $m->id }}" wire:click="open({{ $m->id }})" @if ($editing === $m->id) aria-current="true" @endif
                        class="block w-full cursor-pointer border-b border-border-soft px-3.5 py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                    <span class="block font-semibold">{{ $m->name }}</span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">{{ $m->district?->name ?? 'No district' }} · {{ $m->isPublic() ? __('Public') : ($m->consent_withdrawn_at ? __('Consent withdrawn') : __('Not public')) }}</span>
                </button>
            @empty
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('No mines yet.') }}</p>
            @endforelse
        </div>
    </nav>

    <div class="grid min-w-0 gap-5">
        @if (! $creating && ! $mine)
            <x-ui.empty icon="pickaxe" :title="__('Mines register')">
                {{ __('Add a mine only after its owner agrees to be listed, and record who agreed, when and how. A mine goes public only with that consent; withdrawing it takes the mine down at once.') }}
            </x-ui.empty>
        @else
            <x-ui.card :title="$creating ? __('New mine') : $mine->name">
                @if ($mine)
                    <p class="-mt-1 mb-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        @if ($mine->isPublic()) <x-ui.badge variant="success">{{ __('Public') }}</x-ui.badge> {{ __('since :apx_date ·', ['apx_date' => $mine->published_at->apxDate()]) }} <a href="{{ route('mines.show', $mine) }}" target="_blank">{{ __('Open') }}</a>
                        @elseif ($mine->consent_withdrawn_at) <x-ui.badge variant="outline">{{ __('Consent withdrawn') }}</x-ui.badge> {{ $mine->consent_withdrawn_at->apxDate() }}
                        @else <x-ui.badge variant="outline">{{ __('Not public') }}</x-ui.badge> @endif
                    </p>
                @endif
                @error('mine') <x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert> @enderror

                <form wire:submit="save" class="grid gap-5" novalidate>
                    <fieldset @disabled(! $editable) class="grid gap-5">
                        <legend class="sr-only">{{ __('Mine') }}</legend>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.field :label="__('Name')" for="mn-name" :error="$err('name')"><x-ui.input id="mn-name" wire:model="form.name" maxlength="160" /></x-ui.field>
                            <x-ui.field :label="__('District')" for="mn-d" :error="$err('district_id')"><x-ui.select id="mn-d" wire:model="form.district_id" :options="['' => __('Choose')] + $districts" /></x-ui.field>
                        </div>
                        <x-ui.field :label="__('Sub-county, parish or village')" for="mn-loc" :error="$err('locality')"><x-ui.input id="mn-loc" wire:model="form.locality" maxlength="160" /></x-ui.field>
                        <x-ui.field :label="__('About the mine')" for="mn-sum" :error="$err('summary')" :hint="__('What is mined, how, since when. Only what the owner agreed to share.')">
                            <x-ui.textarea id="mn-sum" wire:model="form.summary" rows="3" maxlength="2000" />
                        </x-ui.field>

                        <div role="group" aria-labelledby="mn-min-label">
                            <span id="mn-min-label" class="mb-1.5 block font-semibold">{{ __('Minerals') }}</span>
                            <ul class="grid max-h-40 gap-x-4 overflow-y-auto rounded border border-border px-3 py-1 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($minerals as $id => $name)
                                    <li wire:key="mm-{{ $id }}"><label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-[15px]"><input type="checkbox" value="{{ $id }}" wire:model="form.minerals" class="size-[18px] accent-primary"> {{ $name }}</label></li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                            <x-ui.field :label="__('Operator')" for="mn-op" :error="$err('operator')"><x-ui.input id="mn-op" wire:model="form.operator" maxlength="160" /></x-ui.field>
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-[15px]"><input type="checkbox" wire:model="form.show_operator" class="size-5 accent-primary"> {{ __('The owner agreed to show it') }}</label>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
                            <x-ui.field :label="__('Latitude')" for="mn-lat" :error="$err('latitude')"><x-ui.input id="mn-lat" wire:model="form.latitude" inputmode="decimal" placeholder="0.18" /></x-ui.field>
                            <x-ui.field :label="__('Longitude')" for="mn-lng" :error="$err('longitude')"><x-ui.input id="mn-lng" wire:model="form.longitude" inputmode="decimal" placeholder="30.08" /></x-ui.field>
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-[15px]"><input type="checkbox" wire:model="form.show_coordinates" class="size-5 accent-primary"> {{ __('The owner agreed to show the exact spot') }}</label>
                        </div>

                        <fieldset class="grid gap-4 rounded border border-border p-4">
                            <legend class="px-1 font-semibold">{{ __('Owner\'s consent') }}</legend>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.field :label="__('Who agreed')" for="mn-cby" :error="$err('consent_by')"><x-ui.input id="mn-cby" wire:model="form.consent_by" maxlength="160" /></x-ui.field>
                                <x-ui.field :label="__('Their role')" for="mn-crole" :error="$err('consent_role')"><x-ui.input id="mn-crole" wire:model="form.consent_role" maxlength="120" :placeholder="__('Licence holder, director')" /></x-ui.field>
                                <x-ui.field :label="__('When')" for="mn-con" :error="$err('consent_on')"><x-ui.input id="mn-con" type="date" wire:model="form.consent_on" /></x-ui.field>
                                <x-ui.field :label="__('How')" for="mn-cm" :error="$err('consent_method')"><x-ui.select id="mn-cm" wire:model="form.consent_method" :options="['' => __('Choose')] + App\Models\Mine::METHODS" /></x-ui.field>
                            </div>
                            <x-ui.field :label="__('Note')" for="mn-cn" :error="$err('consent_note')" :hint="__('Where the letter or email is kept, and anything they asked us not to show.')">
                                <x-ui.textarea id="mn-cn" wire:model="form.consent_note" rows="2" maxlength="1000" />
                            </x-ui.field>
                        </fieldset>
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($editable) <x-ui.button type="submit" :variant="$mine && ! $mine->isPublic() ? 'default' : 'primary'">{{ __('Save') }}</x-ui.button> @endif
                        @if ($mine && $can['update'] && ! $mine->isPublic()) <x-ui.button wire:click="publish">{{ __('Publish') }}</x-ui.button> @endif
                        @if ($mine && $can['update'] && $mine->isPublic()) <x-ui.button variant="default" wire:click="unpublish">{{ __('Take off the register') }}</x-ui.button> @endif
                        <x-ui.button variant="ghost" wire:click="close">{{ __('Close') }}</x-ui.button>
                        @if ($mine && $can['delete'])
                            <x-ui.button variant="ghost-danger" class="ml-auto" wire:click="delete" :data-confirm-label="__('Remove')" wire:confirm="Remove “{{ $mine->name }}” from the register?"><x-ui.icon name="trash-2" /> {{ __('Remove') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            </x-ui.card>

            @if ($mine && $can['update'])
                <x-ui.card :title="__('Listings from this mine')">
                    @if (! $mine->district_id)
                        <p class="text-sm text-muted-foreground">{{ __('Set the district first: live listings in it show here to link.') }}</p>
                    @elseif ($candidates->isEmpty())
                        <p class="text-sm text-muted-foreground">{{ __('No live listings in :name.', ['name' => $mine->district->name]) }}</p>
                    @else
                        <ul class="grid gap-1">
                            @foreach ($candidates as $l)
                                <li wire:key="ml-{{ $l->id }}"><label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-[15px]"><input type="checkbox" value="{{ $l->id }}" wire:model="linked" class="size-[18px] accent-primary"> {{ $l->title }}</label></li>
                            @endforeach
                        </ul>
                        <x-ui.button size="sm" variant="default" class="mt-3" wire:click="saveLinks">{{ __('Save links') }}</x-ui.button>
                    @endif
                </x-ui.card>

                @if ($mine->consent_on && ! $mine->consent_withdrawn_at)
                    <x-ui.card :title="__('Consent withdrawn?')">
                        <p class="mb-3 text-sm text-muted-foreground">{{ __('If the owner withdraws consent, record it here: the mine comes off the register at once, its exact coordinates are cleared and its listings are unlinked.') }}</p>
                        <x-ui.field :label="__('Who withdrew it, and how')" for="mn-wd" :error="$errors->first('withdrawNote')"><x-ui.input id="mn-wd" wire:model="withdrawNote" maxlength="500" /></x-ui.field>
                        <x-ui.button size="sm" variant="ghost-danger" class="mt-3" wire:click="withdrawConsent">{{ __('Record the withdrawal') }}</x-ui.button>
                    </x-ui.card>
                @endif
            @endif
        @endif
    </div>
</div>
