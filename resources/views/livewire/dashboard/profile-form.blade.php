@php
    use App\Enums\ProfileStatus;
    use App\Models\Profile;
    $err = fn ($k) => $errors->first($k);
    $company = $kind === 'company';
    $starts = [
        'individual' => ['user-round', __('A professional'), 'Your own profile: what you do, where, your qualifications and work. Clients contact or hire you directly.'],
        'company' => ['building-2', __('A company'), 'Your firm: its services, experience and the people who work with you.'],
        'supplier' => ['truck', __('An equipment supplier'), 'Your equipment business in the supplier directory, with the equipment you list on the marketplace as its products.'],
    ];
    $supplier = $kind === 'supplier';
    $background = [
        'qualifications' => [__('Qualifications'), 'Degrees and where from.'],
        'certifications' => [__('Certifications and licences'), 'Registration (for example with the Uganda Institution of Professional Engineers), licences, competent-person status.'],
        'memberships' => [__('Professional memberships'), 'Bodies you belong to.'],
        'projects' => [__('Previous projects'), 'Project, client (if you may name them), your role, the year.'],
        'contribution' => [__('Contribution to mining communities and professional achievements'), 'Community work, teaching, awards, publications.'],
    ];
@endphp

<div class="grid gap-5">
    {{-- No profile yet: choose what to create --}}
    @if (! $profile)
        @if (! $canCreate)
            <x-ui.empty icon="user-round" :title="__('Profiles are for professionals and companies')">
                {{ __('Ask for the Professional or Company role from your') }} <a href="{{ route('dashboard') }}">{{ __('overview') }}</a>{{ __('. Once our team approves it, you can create a profile here.') }}
            </x-ui.empty>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($starts as $k => [$icon, $label, $text])
                    @continue(in_array($k, $mine, true) || ! array_key_exists($k, $kinds))
                    <x-ui.card>
                        <div class="flex items-start gap-4">
                            <span class="grid size-12 flex-none place-items-center rounded border border-border bg-card-head"><x-ui.icon :name="$icon" class="size-6 text-muted-foreground" /></span>
                            <div>
                                <h2 class="text-lg font-bold">{{ $label }}</h2>
                                <p class="mt-1 text-[15px] text-muted-foreground">{{ $text }}</p>
                                <x-ui.button class="mt-3" wire:click="create('{{ $k }}')">{{ __('Create the profile') }}</x-ui.button>
                            </div>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    @else
        {{-- Which profile, and which part of it --}}
        <div class="flex flex-wrap items-center gap-3">
            @if (count($mine) > 1 || ($canCreate && count($mine) < count($kinds)))
                <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Profile') }}">
                    @foreach ($kinds as $k => $label)
                        @if (in_array($k, $mine, true))
                            <button type="button" wire:click="switchKind('{{ $k }}')" aria-pressed="{{ $kind === $k ? 'true' : 'false' }}"
                                    class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
                        @elseif ($canCreate)
                            <button type="button" wire:click="create('{{ $k }}')" class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm text-muted-foreground hover:text-foreground"><x-ui.icon name="plus" class="inline size-3.5" /> {{ $label }}</button>
                        @endif
                    @endforeach
                </div>
            @endif
            <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Section') }}">
                @foreach (['profile' => 'Profile', 'services' => 'Services', 'enquiries' => 'Enquiries', 'team' => $company ? __('People') : 'Companies'] as $t => $label)
                    <button type="button" wire:click="$set('tab', '{{ $t }}')" aria-pressed="{{ $tab === $t ? 'true' : 'false' }}"
                            class="flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center gap-1.5 rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                        {{ $label }}
                        @if ($t === 'enquiries' && $inquiries->isNotEmpty()) <span class="font-mono text-xs">{{ $inquiries->count() }}</span> @endif
                        @if ($t === 'team' && ! $company && $companies->whereNull('pivot.accepted_at')->isNotEmpty()) <x-ui.badge variant="primary">{{ __(':value new', ['value' => $companies->whereNull('pivot.accepted_at')->count()]) }}</x-ui.badge> @endif
                    </button>
                @endforeach
            </div>
            <x-ui.button variant="default" class="ml-auto" :href="route('experts.show', $profile)" target="_blank">
                <x-ui.icon name="eye" /> {{ $profile->isPublic() ? __('View the public profile') : __('Preview') }}
            </x-ui.button>
        </div>

        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="grid min-w-0 gap-5">
                @if ($tab === 'services')
                    <x-ui.card :title="__('Services you offer')" flush>
                        <x-slot:heading>
                            @if ($editing < 0) <x-ui.button size="sm" class="ml-auto" wire:click="editService(0)"><x-ui.icon name="plus" /> {{ __('Add a service') }}</x-ui.button> @endif
                        </x-slot:heading>
                        @if ($editing >= 0)
                            <form wire:submit="saveService" class="grid gap-4 border-b border-border px-[15px] py-4">
                                @error('service') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <x-ui.field :label="__('Name')" for="ps-title" :error="$err('svc.title')"><x-ui.input id="ps-title" wire:model="svc.title" maxlength="140" :placeholder="__('Grade control sampling')" /></x-ui.field>
                                    <x-ui.field :label="__('Falls under (optional)')" for="ps-cat" :hint="__('Lists you on that service\'s page.')" :error="$err('svc.service_id')">
                                        <x-ui.select id="ps-cat" wire:model="svc.service_id" :options="['' => __('None')] + $catalogue" />
                                    </x-ui.field>
                                </div>
                                <x-ui.field :label="__('Scope')" for="ps-scope" :hint="__('What it covers, and what it does not.')" :error="$err('svc.scope')"><x-ui.textarea id="ps-scope" wire:model="svc.scope" rows="4" maxlength="5000" /></x-ui.field>
                                <x-ui.field :label="__('Deliverables')" for="ps-del" :hint="__('What the client receives.')" :error="$err('svc.deliverables')"><x-ui.textarea id="ps-del" wire:model="svc.deliverables" rows="3" maxlength="3000" /></x-ui.field>
                                <x-ui.field :label="__('Information you need from the client')" for="ps-info" :error="$err('svc.information_needed')"><x-ui.textarea id="ps-info" wire:model="svc.information_needed" rows="3" maxlength="3000" /></x-ui.field>
                                <div class="grid gap-4 sm:grid-cols-[1fr_1fr_110px]">
                                    <x-ui.field :label="__('Time')" for="ps-dur" :error="$err('svc.duration')"><x-ui.input id="ps-dur" wire:model="svc.duration" maxlength="80" :placeholder="__('2–3 weeks')" /></x-ui.field>
                                    <x-ui.field :label="__('Fee')" for="ps-price" :hint="__('Empty means you quote.')" :error="$err('svc.price')"><x-ui.money-input id="ps-price" wire:model="svc.price" :currency="$svc['currency']" /></x-ui.field>
                                    <x-ui.field :label="__('Currency')" for="ps-cur"><x-ui.select id="ps-cur" wire:model.live="svc.currency" :options="$currencies" /></x-ui.field>
                                </div>
                                <p class="text-sm text-muted-foreground">{{ __('Our team reviews each service before it is listed. Changing the name, scope, deliverables or fee of a live service sends it back for review.') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    <x-ui.button type="submit" variant="default">{{ __('Save') }}</x-ui.button>
                                    <x-ui.button type="button" wire:click="saveService(true)">{{ __('Save and submit') }}</x-ui.button>
                                    <x-ui.button type="button" variant="ghost" wire:click="$set('editing', -1)">{{ __('Cancel') }}</x-ui.button>
                                </div>
                            </form>
                        @endif
                        @forelse ($services as $s)
                            <article class="flex flex-wrap items-center gap-3 border-b border-border-soft px-[15px] py-3 last:border-0" wire:key="ps-{{ $s->id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-2"><b>{{ $s->title }}</b>
                                        <x-ui.badge :variant="['published' => 'success', 'pending' => 'primary', 'rejected' => 'claim'][$s->status] ?? 'outline'">{{ $s->statusLabel() }}</x-ui.badge></p>
                                    <p class="text-sm text-muted-foreground"><span class="font-mono">{{ $s->priceLabel() }}</span>@if ($s->duration) · {{ $s->duration }}@endif @if ($s->service) · {{ $s->service->title }}@endif</p>
                                    @if ($s->status === 'rejected' && $s->review_note) <p class="mt-1 text-sm">{{ __('From our team: :review_note', ['review_note' => $s->review_note]) }}</p> @endif
                                </div>
                                @if ($s->status !== 'pending') <x-ui.button size="sm" variant="ghost" wire:click="editService({{ $s->id }})">{{ __('Edit') }}</x-ui.button> @endif
                                @if (in_array($s->status, ['draft', 'rejected'], true)) <x-ui.button size="sm" wire:click="serviceAction({{ $s->id }}, 'submit')">{{ __('Submit') }}</x-ui.button> @endif
                                @if (in_array($s->status, ['pending', 'published'], true)) <x-ui.button size="sm" variant="ghost" wire:click="serviceAction({{ $s->id }}, 'withdraw')">{{ $s->status === 'pending' ? __('Withdraw') : __('Unlist') }}</x-ui.button> @endif
                                @if ($s->isPublic()) <x-ui.button size="sm" variant="ghost" :href="$s->url()" target="_blank">{{ __('View') }}</x-ui.button> @endif
                                <x-ui.button size="sm" variant="ghost-danger" wire:click="serviceAction({{ $s->id }}, 'delete')" wire:confirm="Delete {{ $s->title }}?">{{ __('Delete') }}</x-ui.button>
                            </article>
                        @empty
                            @if ($editing < 0)
                                <x-ui.empty icon="briefcase" :title="__('No services yet')">{{ __('Offer fixed-scope work clients can order from your profile: what it covers, what they receive, the time and the fee or a quote.') }}</x-ui.empty>
                            @endif
                        @endforelse
                    </x-ui.card>
                @elseif ($tab === 'enquiries')
                    <x-ui.card :title="__('Enquiries and hire requests')" flush>
                        @forelse ($inquiries as $i)
                            <article class="border-b border-border-soft px-[15px] py-3 last:border-0" wire:key="i-{{ $i->id }}">
                                <p class="flex flex-wrap items-center gap-2">
                                    <b>{{ $i->name }}</b>
                                    <x-ui.badge :variant="$i->isHire() ? 'primary' : 'outline'">{{ $i->isHire() ? __('Hire request') : __('Question') }}</x-ui.badge>
                                    <span class="text-sm text-muted-foreground">{{ $i->created_at->apxDateTime() }}</span>
                                </p>
                                <p class="mt-1 whitespace-pre-line">{{ $i->body }}</p>
                                <p class="mt-1 text-sm"><a href="mailto:{{ $i->email }}">{{ $i->email }}</a>@if ($i->phone) · <a href="tel:{{ $i->phone }}">{{ $i->phone }}</a>@endif</p>
                            </article>
                        @empty
                            <x-ui.empty icon="inbox" :title="__('No enquiries yet')">{{ __('Questions and hire requests from your public profile show here, and you are told of each one.') }}</x-ui.empty>
                        @endforelse
                    </x-ui.card>
                @elseif ($tab === 'team')
                    @if ($company)
                        <x-ui.card :title="__('People on your company profile')">
                            <form wire:submit="invite" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,0.7fr)_auto] sm:items-end">
                                <x-ui.field :label="__('Their email on :value', ['value' => config('app.name')])" for="m-email" :error="$err('memberEmail')">
                                    <x-ui.input id="m-email" type="email" wire:model="memberEmail" :invalid="(bool) $err('memberEmail')" />
                                </x-ui.field>
                                <x-ui.field :label="__('Role (optional)')" for="m-role" :error="$err('memberRole')">
                                    <x-ui.input id="m-role" wire:model="memberRole" maxlength="80" :placeholder="__('Principal geologist')" />
                                </x-ui.field>
                                <x-ui.button type="submit">{{ __('Invite') }}</x-ui.button>
                            </form>
                            <p class="mt-2 text-sm text-muted-foreground">{{ __('They need a professional profile of their own, and appear on yours only once they accept and their profile is live.') }}</p>
                            <ul class="mt-4 grid gap-2">
                                @forelse ($members as $m)
                                    <li class="flex flex-wrap items-center gap-3 rounded border border-border-soft px-3 py-2" wire:key="m-{{ $m->id }}">
                                        <x-ui.avatar :name="$m->name" :src="$m->photoUrl()" class="size-9 text-xs" />
                                        <span class="min-w-0 flex-1"><b>{{ $m->name }}</b> <span class="text-sm text-muted-foreground">{{ $m->pivot->role }}</span></span>
                                        @if (! $m->pivot->accepted_at) <x-ui.badge variant="outline">{{ __('Invited') }}</x-ui.badge>
                                        @elseif (! $m->isPublic()) <x-ui.badge variant="outline">{{ __('Profile not live') }}</x-ui.badge>
                                        @else <x-ui.badge variant="success">{{ __('Listed') }}</x-ui.badge> @endif
                                        <x-ui.button size="sm" variant="ghost-danger" wire:click="removeMember({{ $m->id }})" wire:confirm="Remove {{ $m->name }} from your company profile?">{{ __('Remove') }}</x-ui.button>
                                    </li>
                                @empty
                                    <li class="text-sm text-muted-foreground">{{ __('Nobody yet.') }}</li>
                                @endforelse
                            </ul>
                        </x-ui.card>
                    @else
                        <x-ui.card :title="__('Companies you work with')">
                            <ul class="grid gap-2">
                                @forelse ($companies as $c)
                                    <li class="flex flex-wrap items-center gap-3 rounded border border-border-soft px-3 py-2" wire:key="c-{{ $c->id }}">
                                        <x-ui.avatar :name="$c->name" :src="$c->photoUrl()" class="size-9 rounded text-xs" />
                                        <span class="min-w-0 flex-1"><b>{{ $c->name }}</b> <span class="text-sm text-muted-foreground">{{ $c->pivot->role }}</span></span>
                                        @if ($c->pivot->accepted_at)
                                            <x-ui.button size="sm" variant="ghost-danger" wire:click="leave({{ $c->id }})" wire:confirm="Leave {{ $c->name }}'s company profile?">{{ __('Leave') }}</x-ui.button>
                                        @else
                                            <x-ui.button size="sm" wire:click="respond({{ $c->id }}, true)">{{ __('Accept') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost" wire:click="respond({{ $c->id }}, false)">{{ __('Decline') }}</x-ui.button>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-sm text-muted-foreground">{{ __('When a company invites you to its profile, you can accept or decline here.') }}</li>
                                @endforelse
                            </ul>
                        </x-ui.card>
                    @endif
                @else
                    <fieldset @disabled($profile->status === ProfileStatus::Pending) class="grid gap-5">
                        <legend class="sr-only">{{ __('Profile') }}</legend>
                        <x-ui.card :title="$company ? __('The company') : __('You')">
                            <div class="grid gap-5">
                                @if ($company)
                                    <div class="flex flex-wrap items-start gap-5">
                                        <x-ui.avatar :name="$profile->name" :src="$profile->photoUrl()" class="size-20 rounded text-2xl" />
                                        <div class="min-w-0 flex-1 basis-60">
                                            <x-ui.image-upload model="logo" :multiple="false" aspect="1:1" :max="512" :min="[96, 96]" id="logo-upload" :label="$profile->photoUrl() ? __('Change the logo') : __('Add a logo')" :hint="__('Square works best. Saved as WebP.')" />
                                            @error('logo') <p class="mt-2 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                                            @if ($profile->photoUrl()) <x-ui.button size="sm" variant="ghost-danger" class="mt-2" wire:click="removeLogo">{{ __('Remove the logo') }}</x-ui.button> @endif
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center gap-4">
                                        <x-ui.avatar :user="$profile->owner" class="size-16 text-xl" />
                                        <p class="text-sm text-muted-foreground">{{ __('Your photo is your account photo.') }} <a href="{{ route('account') }}">{{ __('Change it on Your account') }}</a>.</p>
                                    </div>
                                @endif
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-ui.field :label="$company ? __('Company name') : __('Name shown to clients')" for="p-name" :error="$err('name')">
                                        <x-ui.input id="p-name" wire:model.live.blur="name" maxlength="120" :invalid="(bool) $err('name')" />
                                    </x-ui.field>
                                    <x-ui.field :label="$company ? __('Line of work') : __('Professional title')" for="p-title" :error="$err('title')">
                                        <x-ui.input id="p-title" wire:model.live.blur="title" maxlength="120" :placeholder="$company ? __('Geological consultancy') : __('Exploration geologist, MSc')" />
                                    </x-ui.field>
                                </div>
                                <x-ui.field :label="__('Headline')" for="p-headline" :hint="__('One line clients see in the directory.')" :error="$err('headline')">
                                    <x-ui.input id="p-headline" wire:model.live.blur="headline" maxlength="160" :placeholder="$company ? __('Exploration, resource estimates and ESIA across western Uganda') : __('Copper and cobalt exploration in the Rwenzori belt')" />
                                </x-ui.field>
                                <x-ui.field :label="$company ? __('About the company') : __('About you')" for="p-bio" :hint="__('What you do, for whom, and how. At least 120 characters.')" :error="$err('bio')">
                                    <x-ui.textarea id="p-bio" wire:model.live.blur="bio" rows="7" maxlength="5000" />
                                </x-ui.field>
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-ui.field :label="$company ? __('Years in operation') : __('Years of experience')" for="p-years" :error="$err('yearsExperience')">
                                        <x-ui.number-input id="p-years" wire:model.live.blur="yearsExperience" :decimals="0" :grouping="false" />
                                    </x-ui.field>
                                    <x-ui.field :label="__('Availability')" for="p-avail" :error="$err('availability')" :hint="__('Clients can send a hire request unless you are not taking work.')">
                                        <x-ui.select id="p-avail" wire:model="availability" :options="Profile::AVAILABILITY" />
                                    </x-ui.field>
                                </div>
                            </div>
                        </x-ui.card>

                        <x-ui.card :title="__('What and where')">
                            <div class="grid gap-5">
                                <fieldset>
                                    <legend class="text-[15px] font-semibold">{{ $supplier ? __('Equipment you supply') : __('Disciplines') }} <span class="font-normal text-muted-foreground">{{ __('(up to 8)') }}</span></legend>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($disciplineOptions as $slug => $label)
                                            <label class="flex cursor-pointer items-center gap-2 rounded-full border border-border px-3 py-1.5 text-sm has-checked:border-link has-checked:bg-link/10 has-checked:font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring">
                                                <input type="checkbox" value="{{ $slug }}" wire:model.live="disciplines" class="sr-only"> {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('disciplines') <p class="mt-2 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                                </fieldset>
                                <fieldset>
                                    <legend class="text-[15px] font-semibold">{{ __('Commodities') }} <span class="font-normal text-muted-foreground">{{ __('(optional, up to 12)') }}</span></legend>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($allMinerals as $m)
                                            <label class="flex cursor-pointer items-center gap-2 rounded-full border border-border px-3 py-1.5 text-sm has-checked:border-link has-checked:bg-link/10 has-checked:font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring">
                                                <input type="checkbox" value="{{ $m->slug }}" wire:model.live="minerals" class="sr-only"> {{ $m->name }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('minerals') <p class="mt-2 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                                </fieldset>
                                <div>
                                    <x-ui.field :label="__('Districts you work in')" for="p-district" :hint="__('Up to ').App\Livewire\Dashboard\ProfileForm::MAX_DISTRICTS.__('. Clients filter the directory by district.')" :error="$err('districtIds')" class="max-w-sm">
                                        <x-ui.select id="p-district" wire:model.live="addDistrict" :placeholder="__('Add a district')" :options="array_diff_key($districtOptions, array_flip($districtIds))" />
                                    </x-ui.field>
                                    @if ($districtIds)
                                        <ul class="mt-2 flex flex-wrap gap-2">
                                            @foreach ($districtIds as $id)
                                                <li class="flex items-center gap-1 rounded-full border border-link bg-link/10 py-1 pr-1 pl-3 text-sm font-semibold">
                                                    {{ $districtOptions[$id] ?? '' }}
                                                    <button type="button" wire:click="removeDistrict({{ $id }})" class="grid size-7 cursor-pointer place-items-center rounded-full hover:bg-card" aria-label="{{ __('Remove :value', ['value' => $districtOptions[$id] ?? '']) }}"><x-ui.icon name="x" class="size-3.5" /></button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                                <fieldset>
                                    <legend class="text-[15px] font-semibold">{{ __('Languages') }}</legend>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach (array_map('__', Profile::LANGUAGES) as $code => $label)
                                            <label class="flex cursor-pointer items-center gap-2 rounded-full border border-border px-3 py-1.5 text-sm has-checked:border-link has-checked:bg-link/10 has-checked:font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring">
                                                <input type="checkbox" value="{{ $code }}" wire:model.live="languages" class="sr-only"> {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <x-ui.field :label="__('Fees')" for="p-fees" :hint="__('Optional. A day rate, a range, or how you quote.')" :error="$err('fees')">
                                    <x-ui.input id="p-fees" wire:model.live.blur="fees" maxlength="300" :placeholder="__('From $450 a day plus travel; fixed quotes for reports')" />
                                </x-ui.field>
                            </div>
                        </x-ui.card>

                        <x-ui.card :title="__('Background')">
                            <div class="grid gap-5">
                                @foreach ($background as $field => [$label, $hint])
                                    <x-ui.field :label="$label" :for="'p-'.$field" :hint="$hint" :error="$err($field)">
                                        <x-ui.textarea :id="'p-'.$field" wire:model.live.blur="{{ $field }}" rows="3" maxlength="5000" />
                                    </x-ui.field>
                                @endforeach
                            </div>
                        </x-ui.card>

                        <x-ui.card :title="__('Representative work')">
                            <div class="grid gap-5">
                                <div>
                                    <ul class="grid gap-2">
                                        @foreach ($profile->getMedia('work') as $file)
                                            <li class="flex items-center gap-2 rounded border border-border-soft px-3 py-2 text-sm" wire:key="w-{{ $file->id }}">
                                                <x-ui.icon name="file-text" /> <a href="{{ $file->getUrl() }}" target="_blank" class="min-w-0 flex-1 truncate">{{ $file->name }}</a>
                                                <span class="text-muted-foreground">{{ $file->human_readable_size }}</span>
                                                <x-ui.button size="sm" variant="ghost-danger" wire:click="removeWork({{ $file->id }})" wire:confirm="Remove {{ $file->name }}?">{{ __('Remove') }}</x-ui.button>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <label class="mt-2 block text-sm font-semibold">{{ __('Add a PDF') }}
                                        <input type="file" wire:model="work" accept="application/pdf" class="mt-1 block w-full text-sm font-normal file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                                        <span class="mt-1 block font-normal text-muted-foreground">{{ __('Public reports or summaries you may share: up to :value, :document_mb MB each. Anyone can download them.', ['value' => App\Livewire\Dashboard\ProfileForm::MAX_WORK_FILES, 'document_mb' => setting('uploads.document_mb')]) }}</span>
                                    </label>
                                    @error('work') <p class="mt-1 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                                </div>
                                <x-ui.field :label="__('Links')" for="p-links" :hint="__('Publications, project pages: one per line, up to 5.')" :error="$err('links')">
                                    <x-ui.textarea id="p-links" wire:model.live.blur="links" rows="3" maxlength="2000" :placeholder="__('https://')" />
                                </x-ui.field>
                                <x-ui.field :label="__('Website')" for="p-web" :error="$err('website')">
                                    <x-ui.input id="p-web" type="url" wire:model.live.blur="website" maxlength="255" :placeholder="__('https://')" />
                                </x-ui.field>
                            </div>
                        </x-ui.card>
                    </fieldset>
                @endif
            </div>

            {{-- Status and next step --}}
            <aside class="grid gap-4 lg:sticky lg:top-20">
                <x-ui.card :title="__('Status')">
                    <p class="flex items-center gap-2"><x-ui.badge :variant="$profile->status->badge()">{{ $profile->status->label() }}</x-ui.badge>
                        @if ($profile->changed_at) <span class="text-sm text-muted-foreground">{{ __('Changes being reviewed') }}</span> @endif</p>
                    @if ($profile->review_note && in_array($profile->status, [ProfileStatus::Rejected, ProfileStatus::TakenDown], true))
                        <x-ui.alert variant="warning" class="mt-3" :title="__('From our team')">{{ $profile->review_note }}</x-ui.alert>
                    @endif
                    <p class="mt-3 text-sm text-muted-foreground">
                        @switch ($profile->status)
                            @case (ProfileStatus::Pending) {{ __('In review: our team usually decides within one working day. Withdraw it to make changes.') }} @break
                            @case (ProfileStatus::Published) {{ __('Live in the experts directory. Changes you save go live at once, and our team reviews them.') }} @break
                            @default {{ __('Only you and our team can see it. Submit it for review to be listed.') }}
                        @endswitch
                    </p>
                    @if ($missing && $profile->status !== ProfileStatus::Published && $profile->status !== ProfileStatus::Pending)
                        <p class="mt-3 text-sm font-semibold">{{ __('Still needed:') }}</p>
                        <ul class="mt-1 list-disc pl-5 text-sm text-muted-foreground">@foreach ($missing as $m) <li>{{ $m }}</li> @endforeach</ul>
                    @endif
                    @error('profile') <x-ui.alert variant="danger" class="mt-3">{{ $message }}</x-ui.alert> @enderror
                    <x-slot:footer>
                        <div class="flex w-full flex-wrap gap-2">
                            @if ($profile->status !== ProfileStatus::Pending && $tab === 'profile')
                                <x-ui.button variant="default" wire:click="save" wire:loading.attr="disabled">{{ __('Save') }}</x-ui.button>
                            @endif
                            @if (in_array($profile->status, [ProfileStatus::Draft, ProfileStatus::Rejected, ProfileStatus::TakenDown], true))
                                <x-ui.button wire:click="submit" wire:loading.attr="disabled">{{ __('Save and submit') }}</x-ui.button>
                            @endif
                            @if (in_array($profile->status, [ProfileStatus::Pending, ProfileStatus::Published], true))
                                <x-ui.button variant="ghost" wire:click="withdraw" wire:confirm="Take your profile back to draft? It stops showing in the directory until you submit it again and it is reviewed.">
                                    {{ $profile->status === ProfileStatus::Pending ? __('Withdraw to edit') : __('Unlist') }}
                                </x-ui.button>
                            @endif
                        </div>
                    </x-slot:footer>
                </x-ui.card>
                <x-apx.sample-notice>{{ __('Publishing will also need an identity check (KYC) once checks open. Clients reach you through your profile; your email and phone are not shown.') }}</x-apx.sample-notice>
            </aside>
        </div>
    @endif
</div>
