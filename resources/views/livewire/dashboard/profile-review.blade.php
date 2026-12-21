@php use App\Enums\ProfileStatus; @endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
    <nav aria-label="{{ __('Profiles') }}" class="grid gap-3">
        <div class="grid grid-cols-2 gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (array_map('__', App\Livewire\Dashboard\ProfileReview::QUEUES) as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex cursor-pointer items-center justify-between gap-1.5 rounded-[3px] px-2 py-1.5 text-left text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }} <span class="font-mono text-xs">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @if ($show === 'services')
                @forelse ($services as $sv)
                    <button type="button" wire:key="sv-{{ $sv->id }}" wire:click="selectService({{ $sv->id }})" @if ($currentService?->id === $sv->id) aria-current="true" @endif
                            class="block w-full cursor-pointer border-b border-border-soft px-3.5 py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                        <span class="block font-semibold">{{ $sv->title }}</span>
                        <span class="mt-0.5 block text-[13px] text-muted-foreground">{{ $sv->profile?->name }} · {{ $sv->submitted_at?->apxDate() }}</span>
                    </button>
                @empty
                    <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('No services waiting.') }}</p>
                @endforelse
            @else
            @forelse ($items as $p)
                <button type="button" wire:key="pr-{{ $p->id }}" wire:click="select({{ $p->id }})" @if ($profile?->id === $p->id) aria-current="true" @endif
                        class="block w-full cursor-pointer border-b border-border-soft px-3.5 py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                    <span class="block font-semibold">{{ $p->name }}</span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">{{ $p->isCompany() ? __('Company') : __('Professional') }} · {{ ($p->changed_at ?? $p->submitted_at ?? $p->updated_at)?->apxDate() }}</span>
                </button>
            @empty
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('Nothing here.') }}</p>
            @endforelse
            @endif
        </div>
    </nav>

    <div class="min-w-0">
        @if ($show === 'services')
            @if (! $currentService)
                <x-ui.empty icon="briefcase" :title="__('Provider services')">{{ __('Check the scope is clear and honest, the deliverables are concrete, and there are no contact details: orders go through the platform.') }}</x-ui.empty>
            @else
                <x-ui.card :title="$currentService->title">
                    <p class="-mt-1 mb-4 text-sm text-muted-foreground">{{ $currentService->profile?->name }} · <span class="font-mono">{{ $currentService->priceLabel() }}</span>@if ($currentService->duration) · {{ $currentService->duration }}@endif @if ($currentService->service) {{ __('· under :title', ['title' => $currentService->service->title]) }}@endif
                        · <a href="{{ $currentService->url() }}" target="_blank">{{ __('Preview') }}</a></p>
                    <dl class="grid gap-x-6 gap-y-2 text-[15px] sm:grid-cols-[160px_1fr]">
                        <dt class="text-muted-foreground">{{ __('Scope') }}</dt><dd class="whitespace-pre-line">{{ $currentService->scope }}</dd>
                        <dt class="text-muted-foreground">{{ __('Deliverables') }}</dt><dd class="whitespace-pre-line">{{ $currentService->deliverables }}</dd>
                        @if ($currentService->information_needed) <dt class="text-muted-foreground">{{ __('Needs') }}</dt><dd class="whitespace-pre-line">{{ $currentService->information_needed }}</dd> @endif
                    </dl>
                    @if ($currentService->profile?->user_id === auth()->id())
                        <x-ui.alert variant="info" class="mt-5">{{ __('This is your own service: someone else on the team reviews it.') }}</x-ui.alert>
                    @elseif ($currentService->status === 'pending')
                        <div class="mt-5 grid gap-3 border-t border-border-soft pt-4">
                            @error('service') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
                            <x-ui.field :label="__('Reason (they see it)')" for="sv-reason" :error="$errors->first('reason')"><x-ui.textarea id="sv-reason" wire:model="reason" rows="2" maxlength="1000" /></x-ui.field>
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button wire:click="approveService"><x-ui.icon name="circle-check" /> {{ __('Approve') }}</x-ui.button>
                                <x-ui.button variant="default" wire:click="sendBackService">{{ __('Send back') }}</x-ui.button>
                            </div>
                        </div>
                    @endif
                </x-ui.card>
            @endif
        @elseif (! $profile)
            <x-ui.empty icon="user-check" :title="__('Profile review')">
                {{ __('Check each profile is a real professional or firm, that its claims are plausible, and that it carries no contact details, which go through the platform. Approve it, or send it back with a reason its owner sees.') }}
            </x-ui.empty>
        @else
            <x-ui.card :title="$profile->name">
                <p class="-mt-1 mb-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <x-ui.badge :variant="$profile->status->badge()">{{ $profile->status->label() }}</x-ui.badge>
                    @if ($profile->changed_at) <x-ui.badge variant="claim">{{ __('Changed :apx_date_time', ['apx_date_time' => $profile->changed_at->apxDateTime()]) }}</x-ui.badge> @endif
                    <span>{{ __(':value · account :value2 (:value3)', ['value' => $profile->isCompany() ? __('Company') : __('Professional'), 'value2' => $profile->owner?->name, 'value3' => $profile->owner?->email]) }}</span>
                    <a href="{{ route('experts.show', $profile) }}" target="_blank">{{ __('Open the profile page') }}</a>
                </p>
                <dl class="grid gap-x-6 gap-y-2 text-[15px] sm:grid-cols-[160px_1fr]">
                    <dt class="text-muted-foreground">{{ __('Title') }}</dt><dd>{{ $profile->title ?: '—' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Headline') }}</dt><dd>{{ $profile->headline ?: '—' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Disciplines') }}</dt><dd>{{ implode(', ', $profile->disciplineNames()) ?: '—' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Districts') }}</dt><dd>{{ $profile->districts->pluck('name')->join(', ') ?: '—' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Commodities') }}</dt><dd>{{ $profile->minerals->pluck('name')->join(', ') ?: '—' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Experience') }}</dt><dd>{{ $profile->experienceLabel() ?? '—' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Fees') }}</dt><dd>{{ $profile->fees ?: '—' }}</dd>
                    @foreach (['bio' => 'About', 'qualifications' => 'Qualifications', 'certifications' => 'Certifications', 'memberships' => 'Memberships', 'projects' => 'Projects', 'contribution' => 'Contribution'] as $f => $label)
                        @if ($profile->{$f}) <dt class="text-muted-foreground">{{ $label }}</dt><dd class="whitespace-pre-line">{{ $profile->{$f} }}</dd> @endif
                    @endforeach
                    @if ($profile->links || $profile->website)
                        <dt class="text-muted-foreground">{{ __('Links') }}</dt>
                        <dd class="break-all">@foreach (array_filter([...($profile->links ?? []), $profile->website]) as $l) <a href="{{ $l }}" target="_blank" rel="noopener nofollow">{{ $l }}</a><br> @endforeach</dd>
                    @endif
                    @if ($profile->getMedia('work')->isNotEmpty())
                        <dt class="text-muted-foreground">{{ __('Files') }}</dt>
                        <dd>@foreach ($profile->getMedia('work') as $f) <a href="{{ $f->getUrl() }}" target="_blank">{{ $f->name }}</a><br> @endforeach</dd>
                    @endif
                </dl>

                @if ($own)
                    <x-ui.alert variant="info" class="mt-5">{{ __('This is your own profile: someone else on the team reviews it.') }}</x-ui.alert>
                @else
                    <div class="mt-5 grid gap-3 border-t border-border-soft pt-4">
                        @error('profile') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
                        @if (in_array($profile->status, [ProfileStatus::Pending, ProfileStatus::Published], true))
                            <x-ui.field :label="__('Reason (they see it)')" for="pr-reason" :error="$errors->first('reason')">
                                <x-ui.textarea id="pr-reason" wire:model="reason" rows="2" maxlength="1000" />
                            </x-ui.field>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            @if ($profile->status === ProfileStatus::Pending)
                                <x-ui.button wire:click="approve"><x-ui.icon name="circle-check" /> {{ __('Approve') }}</x-ui.button>
                                <x-ui.button variant="default" wire:click="sendBack">{{ __('Send back') }}</x-ui.button>
                            @endif
                            @if ($profile->status === ProfileStatus::Published)
                                @if ($profile->changed_at) <x-ui.button wire:click="reviewed"><x-ui.icon name="check" /> {{ __('Changes are fine') }}</x-ui.button> @endif
                                <x-ui.button variant="destructive" wire:click="takeDown" wire:confirm="Take this profile off the directory now?">{{ __('Take down') }}</x-ui.button>
                            @endif
                        </div>
                    </div>
                @endif
            </x-ui.card>
        @endif
    </div>
</div>
