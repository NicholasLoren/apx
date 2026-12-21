@php
    $editable = $creating ? $can['create'] : ($service && $can['update']);
    $err = fn ($k) => $errors->first('form.'.$k);
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[280px_minmax(0,1fr)]">
    {{-- The offerings, by family: pick one to edit. --}}
    <nav aria-label="{{ __('Services') }}" class="grid gap-3">
        <div class="flex gap-2">
            <div class="min-w-0 flex-1"><x-ui.search id="services-search" :label="__('Find a service')" wire:model.live.debounce.300ms="search" /></div>
            @if ($can['create'])
                <x-ui.button variant="default" class="flex-none" wire:click="create" :aria-label="__('Add a service')"><x-ui.icon name="plus" /></x-ui.button>
            @endif
        </div>
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @foreach (array_map(fn ($f) => array_map('__', $f), App\Models\Service::FAMILIES) as $key => [$familyName])
                @continue(! $services->has($key))
                <h2 class="border-b border-border-soft bg-card-head px-3.5 py-2 text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">{{ $familyName }}</h2>
                <ul>
                    @foreach ($services[$key] as $s)
                        <li wire:key="s-{{ $s->id }}" class="border-b border-border-soft last:border-0">
                            <button type="button" wire:click="$set('slug', '{{ $s->slug }}')" @if (! $creating && $s->slug === $slug) aria-current="true" @endif
                                    class="flex w-full cursor-pointer items-baseline gap-2 px-3.5 py-2.5 text-left text-[15px] hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:font-bold aria-[current=true]:shadow-[inset_3px_0_0_var(--apx-cta)]">
                                <span class="min-w-0 flex-1 truncate">{{ $s->title }}</span>
                                @unless ($s->published) <x-ui.badge variant="outline">{{ __('Hidden') }}</x-ui.badge> @endunless
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endforeach
            @if ($services->isEmpty())
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ $search !== '' ? __('No service matches “').$search.'”.' : __('No services yet.') }}</p>
            @endif
        </div>
        <p class="text-sm text-muted-foreground">{{ __(':count :value on the', ['count' => $services->flatten()->count(), 'value' => Str::plural('service', $services->flatten()->count())]) }} <a href="{{ route('services.index') }}">{{ __('public services page') }}</a>.</p>
    </nav>

    @if ($creating || $service)
        <x-ui.card :title="$creating ? __('Add a service') : $service->title" wire:key="editor-{{ $creating ? 'new' : $service->id }}">
            @if ($service)
                <x-slot:heading>
                    <span class="flex-1"></span>
                    @if ($can['update'] && $position[1] > 1)
                        <x-ui.button size="icon" variant="ghost" wire:click="move(-1)" :disabled="$position[0] === 0" :aria-label="__('Move :title up', ['title' => $service->title])"><x-ui.icon name="arrow-up" /></x-ui.button>
                        <x-ui.button size="icon" variant="ghost" wire:click="move(1)" :disabled="$position[0] === $position[1] - 1" :aria-label="__('Move :title down', ['title' => $service->title])"><x-ui.icon name="arrow-down" /></x-ui.button>
                    @endif
                    @if ($service->published)
                        <a href="{{ route('services.show', $service->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm">{{ __('View page') }} <x-ui.icon name="external-link" class="size-3.5" /></a>
                    @endif
                </x-slot:heading>
                <p class="text-sm text-muted-foreground">
                    {{ __('Address /services/:slug. :value of :value2 in :family_name. Last changed :apx_date_time:value3.', ['slug' => $service->slug, 'value' => $position[0] + 1, 'value2' => $position[1], 'family_name' => $service->familyName(), 'apx_date_time' => $service->updated_at->apxDateTime(), 'value3' => $service->editor ? ' by '.$service->editor->name : '']) }}
                </p>
            @endif
            @unless ($editable)
                <x-ui.alert variant="info" class="mt-4">{{ __('You can see the services. Changing them needs the permission “Edit services catalogue”.') }}</x-ui.alert>
            @endunless

            <form wire:submit="save" class="mt-5 grid gap-5" novalidate>
                <fieldset @disabled(! $editable) class="grid gap-5">
                    <legend class="sr-only">{{ __('Service') }}</legend>

                    <x-ui.field :label="__('Name')" for="sv-title" :error="$err('title')">
                        <x-ui.input id="sv-title" wire:model="form.title" maxlength="120" :invalid="(bool) $err('title')" />
                    </x-ui.field>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('Category')" for="sv-category" :error="$err('category')" :hint="__('The section on the services page. Edit the categories in Settings → Dropdown lists.')">
                            <x-ui.select id="sv-category" wire:model="form.category" :placeholder="__('Choose a category')" :options="$categories" :invalid="(bool) $err('category')" />
                        </x-ui.field>
                        <x-ui.field :label="__('Family')" for="sv-family" :error="$err('family')" :hint="__('The wider group: its page and the home page.')">
                            <x-ui.select id="sv-family" wire:model="form.family" :options="collect(App\Models\Service::FAMILIES)->map(fn ($f) => $f[0])->all()" />
                        </x-ui.field>
                    </div>

                    <x-ui.field :label="__('Summary')" for="sv-summary" :error="$err('summary')" :hint="__('One or two sentences for the cards and search engines.')">
                        <x-ui.textarea id="sv-summary" wire:model="form.summary" rows="2" maxlength="300" :invalid="(bool) $err('summary')" />
                    </x-ui.field>

                    <x-ui.field :label="__('About')" for="sv-body" :error="$err('body')" :hint="__('Optional. More detail for the service page; leave a blank line between paragraphs.')">
                        <x-ui.textarea id="sv-body" wire:model="form.body" rows="5" maxlength="5000" :invalid="(bool) $err('body')" />
                    </x-ui.field>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field :label="__('Icon')" for="sv-icon" :error="$err('icon')">
                            <x-ui.select id="sv-icon" wire:model.live="form.icon" :options="App\Models\Service::ICONS" />
                        </x-ui.field>
                        <x-ui.field :label="__('Booking form asks about')" for="sv-book" :error="$err('consultation_service')" :hint="__('Chosen for the visitor on the service page\'s booking form.')">
                            <x-ui.select id="sv-book" wire:model="form.consultation_service" :options="['' => __('Let the visitor choose')] + $bookAs" />
                        </x-ui.field>
                    </div>

                    {{-- Activities (FR-11): ordered, saved with the form. --}}
                    <div role="group" aria-labelledby="sv-act-label" class="grid gap-2">
                        <div class="flex flex-wrap items-baseline gap-x-3">
                            <span id="sv-act-label" class="font-semibold">{{ __('What we do') }}</span>
                            <span class="text-sm text-muted-foreground">{{ __('The activities listed on the service page, in this order.') }}</span>
                        </div>
                        @if ($form['activities'])
                            <ol class="grid gap-2">
                                @foreach ($form['activities'] as $i => $activity)
                                    <li wire:key="act-{{ $i }}-{{ count($form['activities']) }}" class="flex items-center gap-1.5">
                                        <span class="w-6 flex-none text-right font-mono text-sm text-muted-foreground">{{ $i + 1 }}</span>
                                        <x-ui.input wire:model="form.activities.{{ $i }}" maxlength="200" :aria-label="__('Activity :value', ['value' => $i + 1])" class="min-w-0 flex-1" :invalid="(bool) $err('activities.'.$i)" />
                                        @if ($editable)
                                            <x-ui.button size="icon" variant="ghost" wire:click="moveItem('activities', {{ $i }}, -1)" :disabled="$loop->first" :aria-label="__('Move activity :value up', ['value' => $i + 1])"><x-ui.icon name="arrow-up" /></x-ui.button>
                                            <x-ui.button size="icon" variant="ghost" wire:click="moveItem('activities', {{ $i }}, 1)" :disabled="$loop->last" :aria-label="__('Move activity :value down', ['value' => $i + 1])"><x-ui.icon name="arrow-down" /></x-ui.button>
                                            <x-ui.button size="icon" variant="ghost-danger" wire:click="removeItem('activities', {{ $i }})" :aria-label="__('Remove activity :value', ['value' => $i + 1])"><x-ui.icon name="x" /></x-ui.button>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                        @if ($e = $errors->first('form.activities*')) <p class="text-sm font-semibold text-destructive" role="alert">{{ $e }}</p> @endif
                        @if ($editable)
                            <x-ui.button size="sm" variant="default" class="w-fit" wire:click="addActivity"><x-ui.icon name="plus" /> {{ __('Add an activity') }}</x-ui.button>
                        @endif
                    </div>

                    {{-- Packages (FR-12): fixed scope, duration, price or "Quote". --}}
                    <div role="group" aria-labelledby="sv-pkg-label" class="grid gap-3">
                        <div class="flex flex-wrap items-baseline gap-x-3">
                            <span id="sv-pkg-label" class="font-semibold">{{ __('Packages') }}</span>
                            <span class="text-sm text-muted-foreground">{{ __('Optional fixed-scope offers. Leave the price empty to show “Quote”.') }}</span>
                        </div>
                        @foreach ($form['packages'] as $i => $package)
                            <div wire:key="pkg-{{ $i }}-{{ count($form['packages']) }}" class="grid gap-4 rounded border border-border bg-card-head/50 p-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="flex-1 text-sm font-semibold text-muted-foreground">{{ __('Package :value', ['value' => $i + 1]) }}</span>
                                    @if ($editable)
                                        <x-ui.button size="icon" variant="ghost" wire:click="moveItem('packages', {{ $i }}, -1)" :disabled="$loop->first" :aria-label="__('Move package :value up', ['value' => $i + 1])"><x-ui.icon name="arrow-up" /></x-ui.button>
                                        <x-ui.button size="icon" variant="ghost" wire:click="moveItem('packages', {{ $i }}, 1)" :disabled="$loop->last" :aria-label="__('Move package :value down', ['value' => $i + 1])"><x-ui.icon name="arrow-down" /></x-ui.button>
                                        <x-ui.button size="icon" variant="ghost-danger" wire:click="removeItem('packages', {{ $i }})" :aria-label="__('Remove package :value', ['value' => $i + 1])"><x-ui.icon name="x" /></x-ui.button>
                                    @endif
                                </div>
                                <div class="grid gap-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                                    <x-ui.field :label="__('Name')" for="pk-{{ $i }}-title" :error="$err('packages.'.$i.'.title')">
                                        <x-ui.input id="pk-{{ $i }}-title" wire:model="form.packages.{{ $i }}.title" maxlength="120" :invalid="(bool) $err('packages.'.$i.'.title')" />
                                    </x-ui.field>
                                    <x-ui.field :label="__('Indicative duration')" for="pk-{{ $i }}-duration" :error="$err('packages.'.$i.'.duration')" :hint="__('e.g. 2–3 weeks')">
                                        <x-ui.input id="pk-{{ $i }}-duration" wire:model="form.packages.{{ $i }}.duration" maxlength="80" />
                                    </x-ui.field>
                                </div>
                                <x-ui.field :label="__('What it includes')" for="pk-{{ $i }}-scope" :error="$err('packages.'.$i.'.scope')" :hint="__('One item per line.')">
                                    <x-ui.textarea id="pk-{{ $i }}-scope" wire:model="form.packages.{{ $i }}.scope" rows="3" maxlength="2000" :invalid="(bool) $err('packages.'.$i.'.scope')" />
                                </x-ui.field>
                                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                                    <x-ui.field :label="__('Currency')" for="pk-{{ $i }}-currency" :error="$err('packages.'.$i.'.currency')">
                                        <x-ui.select id="pk-{{ $i }}-currency" wire:model.live="form.packages.{{ $i }}.currency" :options="array_combine($currencies, $currencies)" />
                                    </x-ui.field>
                                    <x-ui.field :label="__('Price from')" for="pk-{{ $i }}-amount" :error="$err('packages.'.$i.'.amount')" :hint="__('Optional. Empty shows “Quote”.')">
                                        <x-ui.money-input id="pk-{{ $i }}-amount" wire:model="form.packages.{{ $i }}.amount" :currency="$package['currency']" :invalid="(bool) $err('packages.'.$i.'.amount')" />
                                    </x-ui.field>
                                </div>
                            </div>
                        @endforeach
                        @if ($editable && count($form['packages']) < 6)
                            <x-ui.button size="sm" variant="default" class="w-fit" wire:click="addPackage"><x-ui.icon name="plus" /> {{ __('Add a package') }}</x-ui.button>
                        @endif
                    </div>

                    {{-- FR-120: standards come from Settings → Dropdown lists → Standards. --}}
                    @php $standardNames = array_values(array_unique(array_merge(array_values(App\Support\Lists\Lists::names('standards')), $form['standards'] ?? []))); @endphp
                    <div role="group" aria-labelledby="sv-std-label">
                        <span id="sv-std-label" class="mb-1.5 block font-semibold">{{ __('Related standards') }}</span>
                        <ul class="grid gap-x-4 rounded border border-border px-3 py-1 sm:grid-cols-2">
                            @foreach ($standardNames as $i => $name)
                                <li wire:key="std-{{ $i }}"><label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-[15px]"><input type="checkbox" value="{{ $name }}" wire:model="form.standards" class="size-[18px] accent-primary"> {{ $name }}</label></li>
                            @endforeach
                        </ul>
                        <p class="mt-1.5 text-sm text-muted-foreground">{{ __('Shown on the service page. Add or rename standards in Settings → Dropdown lists → Standards.') }}</p>
                        @if ($e = $errors->first('form.standards*')) <p class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $e }}</p> @endif
                    </div>

                    {{-- Related minerals: link to their atlas pages. --}}
                    <div x-data="{ q: '' }" role="group" aria-labelledby="sv-min-label">
                        <div class="mb-1.5 flex flex-wrap items-baseline gap-x-3">
                            <span id="sv-min-label" class="font-semibold">{{ __('Related minerals') }}</span>
                            <span class="text-sm text-muted-foreground" x-text="$wire.form.minerals.length + ' chosen'">{{ __(':value chosen', ['value' => count($form['minerals'])]) }}</span>
                        </div>
                        <input type="search" x-model="q" placeholder="{{ __('Filter minerals') }}" aria-label="{{ __('Filter minerals') }}"
                               class="mb-2 h-9 w-full max-w-72 rounded border border-input bg-card px-2.5 text-[15px] focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20">
                        <ul class="grid max-h-56 gap-x-4 overflow-y-auto rounded border border-border px-3 py-1 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($minerals as $id => $name)
                                <li wire:key="mn-{{ $id }}" x-show="! q || @js(mb_strtolower($name)).includes(q.toLowerCase())">
                                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-[15px]">
                                        <input type="checkbox" value="{{ $id }}" wire:model="form.minerals" class="size-[18px] accent-primary"> {{ $name }}
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                        @if ($e = $errors->first('form.minerals*')) <p class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $e }}</p> @endif
                    </div>

                    <label class="inline-flex min-h-11 w-fit cursor-pointer items-center gap-3 text-[15px]">
                        <input type="checkbox" wire:model="form.published" class="size-5 accent-primary">
                        <span><b class="font-semibold">{{ __('Show on the public services pages') }}</b> <span class="block text-sm text-muted-foreground">{{ __('Hidden services keep their content but have no page.') }}</span></span>
                    </label>
                </fieldset>

                @if ($editable)
                    <div class="flex flex-wrap items-center gap-2 border-t border-border pt-5">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $creating ? __('Add the service') : __('Save changes') }}</x-ui.button>
                        @if ($creating)
                            <x-ui.button variant="ghost" wire:click="cancelCreate">{{ __('Cancel') }}</x-ui.button>
                        @endif
                        <span class="flex-1"></span>
                        @if ($service && $can['delete'])
                            <x-ui.button variant="ghost-danger" wire:click="delete"
                                         wire:confirm="Remove {{ $service->title }} for good? Its page, activities and packages go away. To take it off the site for now, untick “Show on the public services pages” instead.">
                                <x-ui.icon name="trash-2" /> {{ __('Remove') }}
                            </x-ui.button>
                        @endif
                    </div>
                @endif
            </form>
        </x-ui.card>
    @else
        <x-ui.empty icon="briefcase" :title="__('No services yet')">
            @if ($can['create']) <x-ui.button wire:click="create">{{ __('Add a service') }}</x-ui.button> @endif
        </x-ui.empty>
    @endif
</div>
