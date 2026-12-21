@php use App\Models\KycCheck; @endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
    <nav aria-label="{{ __('Checks') }}" class="grid gap-3">
        <div class="grid grid-cols-2 gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (array_map('__', App\Livewire\Dashboard\KycReview::QUEUES) as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex cursor-pointer items-center justify-between gap-1.5 rounded-[3px] px-2 py-1.5 text-left text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }} <span class="font-mono text-xs">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($items as $c)
                <button type="button" wire:key="k-{{ $c->id }}" wire:click="select({{ $c->id }})" @if ($current?->id === $c->id) aria-current="true" @endif
                        class="block w-full cursor-pointer border-b border-border-soft px-3.5 py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                    <span class="block font-semibold">{{ $c->legal_name }}</span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">{{ $c->isCompany() ? 'Company: '.$c->company_name : __('Person') }} · {{ $c->submitted_at?->apxDate() }}</span>
                </button>
            @empty
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('Nothing here.') }}</p>
            @endforelse
        </div>
    </nav>

    <div class="min-w-0">
        @if (! $current)
            <x-ui.empty icon="id-card" :title="__('KYC checks')">
                {{ __('Open each file, compare the selfie with the document photo by eye, check the name matches the account and the proof of address is recent. Each file you open is recorded in the audit log.') }}
            </x-ui.empty>
        @else
            <x-ui.card :title="$current->legal_name">
                <p class="-mt-1 mb-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <x-ui.badge :variant="$current->status->badge()">{{ $current->status->label() }}</x-ui.badge>
                    <span>{{ __('Account :value (:value2)', ['value' => $current->user?->name, 'value2' => $current->user?->email]) }}</span>
                </p>
                <dl class="grid gap-x-6 gap-y-2 text-[15px] sm:grid-cols-[180px_1fr]">
                    <dt class="text-muted-foreground">{{ __('Identity document') }}</dt><dd>{{ __(KycCheck::ID_TYPES[$current->id_type] ?? $current->id_type) }}{{ $current->id_expires_on ? __(', valid until ').$current->id_expires_on->apxDate() : __(', no expiry') }}</dd>
                    <dt class="text-muted-foreground">{{ __('Proof of address') }}</dt><dd>{{ __(':value, dated :value2', ['value' => __(KycCheck::ADDRESS_TYPES[$current->address_type] ?? $current->address_type), 'value2' => $current->address_dated?->apxDate()]) }}</dd>
                    @if ($current->isCompany())
                        <dt class="text-muted-foreground">{{ __('Company') }}</dt><dd>{{ __(':company_name, registration :registration_number', ['company_name' => $current->company_name, 'registration_number' => $current->registration_number]) }}</dd>
                    @endif
                    @if ($current->licence_number) <dt class="text-muted-foreground">{{ __('Mining licence') }}</dt><dd>{{ $current->licence_number }}</dd> @endif
                    @if ($current->decided_at) <dt class="text-muted-foreground">{{ __('Decided') }}</dt><dd>{{ __(':apx_date_time by :value', ['apx_date_time' => $current->decided_at->apxDateTime(), 'value' => $current->decider?->name ?? 'the system']) }}@if ($current->reason): {{ $current->reason }}@endif</dd> @endif
                </dl>
                <h3 class="mt-5 font-bold">{{ __('Files') }}</h3>
                @if ($current->files_deleted_at)
                    <p class="mt-1 text-sm text-muted-foreground">{{ __('Deleted on :apx_date under the retention rule.', ['apx_date' => $current->files_deleted_at->apxDate()]) }}</p>
                @else
                    <ul class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($current->files as $f)
                            <li><a href="{{ route('dashboard.kyc.file', $f) }}" target="_blank" class="flex items-center gap-2 rounded border border-border-soft px-3 py-2"><x-ui.icon name="{{ $f->kind === 'selfie' ? 'camera' : 'file-text' }}" /> {{ __(KycCheck::FILE_KINDS[$f->kind] ?? $f->kind) }} <span class="ml-auto text-xs text-muted-foreground">{{ __('opening is recorded') }}</span></a></li>
                        @endforeach
                    </ul>
                @endif

                @if ($mayDecide && $current->status === $pending)
                    @if ($current->user_id === auth()->id())
                        <x-ui.alert variant="info" class="mt-5">{{ __('This is your own check: another officer decides it.') }}</x-ui.alert>
                    @else
                        <div class="mt-5 grid gap-3 border-t border-border-soft pt-4">
                            @error('decision') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
                            <x-ui.field :label="__('What they need to fix (they see this)')" for="kr-reason" :error="$errors->first('reason')">
                                <x-ui.textarea id="kr-reason" wire:model="reason" rows="2" maxlength="1000" />
                            </x-ui.field>
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button wire:click="decide('verified')"><x-ui.icon name="badge-check" /> {{ __('Verify') }}</x-ui.button>
                                <x-ui.button variant="default" wire:click="decide('more_info')">{{ __('Ask for more information') }}</x-ui.button>
                                <x-ui.button variant="destructive" wire:click="decide('rejected')" wire:confirm="Reject this check?">{{ __('Reject') }}</x-ui.button>
                            </div>
                        </div>
                    @endif
                @endif
            </x-ui.card>
        @endif
    </div>
</div>
