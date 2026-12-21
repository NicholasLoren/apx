@php
    use App\Enums\KycStatus;
    use App\Models\KycCheck;
    $err = fn ($k) => $errors->first($k);
    $canSend = $open && (! $latest || $latest->status !== KycStatus::Pending);
@endphp

<div class="grid max-w-3xl gap-5">
    @if (! $open)
        <x-ui.empty icon="id-card" :title="__('Identity checks open soon')">
            {{ __('You can use :value as you do now. When identity checks open, you verify once to publish listings and profiles and take paid work.', ['value' => config('app.name')]) }}
        </x-ui.empty>
    @else
        @if ($latest)
            <x-ui.card :title="__('Your check')">
                <p class="flex flex-wrap items-center gap-2">
                    <x-ui.badge :variant="$latest->status->badge()">{{ $latest->status->label() }}</x-ui.badge>
                    <span class="text-sm text-muted-foreground">{{ __('Sent :value', ['value' => $latest->submitted_at?->apxDate()]) }}@if ($latest->decided_at) {{ __('· decided :apx_date', ['apx_date' => $latest->decided_at->apxDate()]) }} @endif</span>
                </p>
                @if ($latest->reason && $latest->status !== KycStatus::Verified)
                    <x-ui.alert variant="warning" class="mt-3" :title="__('From our team')">{{ $latest->reason }}</x-ui.alert>
                @endif
                @if ($level = App\Support\Identity\Levels::of(auth()->user()))
                    <p class="mt-3 text-[15px]"><x-ui.icon name="badge-check" class="inline size-4 text-up" /> <b>{{ __(App\Support\Identity\Levels::LEVELS[$level]) }}</b>{{ __(': :value. This is the badge others see on your offers and profile.', ['value' => __(App\Support\Identity\Levels::CHECKS[$level])]) }}</p>
                @endif
                @if ($latest->status === KycStatus::Verified && $latest->id_expires_on)
                    <p class="mt-3 text-sm text-muted-foreground">{{ __('Your document is valid until :apx_date. We remind you before then.', ['apx_date' => $latest->id_expires_on->apxDate()]) }}</p>
                @endif
            </x-ui.card>
        @endif

        @if ($canSend && ! ($verified && $latest?->status === KycStatus::Verified))
            <form wire:submit="submit" class="grid gap-5">
                <x-ui.card :title="__('Who is verifying')">
                    <div class="grid gap-5">
                        <div class="flex gap-1 rounded border border-border bg-card-head p-1" role="group" aria-label="{{ __('Verifying as') }}">
                            @foreach (['person' => 'Myself', 'company' => 'A company'] as $k => $label)
                                <button type="button" wire:click="$set('kind', '{{ $k }}')" aria-pressed="{{ $kind === $k ? 'true' : 'false' }}"
                                        class="min-h-10 flex-1 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card aria-pressed:text-foreground aria-pressed:shadow-panel">{{ $label }}</button>
                            @endforeach
                        </div>
                        <x-ui.field :label="__('Your full name, as on the document')" for="k-name" :error="$err('legalName')">
                            <x-ui.input id="k-name" wire:model="legalName" maxlength="160" autocomplete="name" />
                        </x-ui.field>
                        @if ($kind === 'company')
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-ui.field :label="__('Registered company name')" for="k-co" :error="$err('companyName')"><x-ui.input id="k-co" wire:model="companyName" maxlength="160" /></x-ui.field>
                                <x-ui.field :label="__('Registration number')" for="k-reg" :error="$err('registrationNumber')"><x-ui.input id="k-reg" wire:model="registrationNumber" maxlength="60" /></x-ui.field>
                            </div>
                        @endif
                        <x-ui.field :label="__('Mining licence number (optional)')" for="k-lic" :error="$err('licenceNumber')"><x-ui.input id="k-lic" wire:model="licenceNumber" maxlength="60" /></x-ui.field>
                    </div>
                </x-ui.card>

                <x-ui.card :title="__('Documents')">
                    <div class="grid gap-5">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.field :label="__('Identity document')" for="k-idt" :error="$err('idType')">
                                <x-ui.select id="k-idt" wire:model="idType" :options="KycCheck::ID_TYPES" />
                            </x-ui.field>
                            <x-ui.field :label="__('Valid until')" for="k-exp" :hint="__('Leave empty if it does not expire.')" :error="$err('idExpiresOn')">
                                <x-ui.input id="k-exp" type="date" wire:model="idExpiresOn" min="{{ today()->toDateString() }}" />
                            </x-ui.field>
                        </div>
                        @foreach (['identity' => 'Photo or scan of the document (both sides of an ID card in one file)', 'selfie' => 'A selfie: your face, clear and well lit'] as $f => $label)
                            <label class="block text-sm font-semibold">{{ $label }}
                                <input type="file" wire:model="{{ $f }}" accept="{{ $f === 'selfie' ? 'image/*' : 'image/*,application/pdf' }}" @if ($f === 'selfie') capture="user" @endif
                                       class="mt-1 block w-full text-sm font-normal file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-1.5 file:font-semibold">
                            </label>
                            @error($f) <p class="-mt-3 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        @endforeach
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.field :label="__('Proof of address')" for="k-addr" :error="$err('addressType')">
                                <x-ui.select id="k-addr" wire:model="addressType" :options="KycCheck::ADDRESS_TYPES" />
                            </x-ui.field>
                            <x-ui.field :label="__('Date on it')" for="k-dated" :hint="__('Within the last three months.')" :error="$err('addressDated')">
                                <x-ui.input id="k-dated" type="date" wire:model="addressDated" max="{{ today()->toDateString() }}" />
                            </x-ui.field>
                        </div>
                        <label class="block text-sm font-semibold">{{ __('The proof of address') }}
                            <input type="file" wire:model="address" accept="image/*,application/pdf" class="mt-1 block w-full text-sm font-normal file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-1.5 file:font-semibold">
                        </label>
                        @error('address') <p class="-mt-3 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        @if ($kind === 'company')
                            <label class="block text-sm font-semibold">{{ __('Company registration certificate') }}
                                <input type="file" wire:model="registration" accept="image/*,application/pdf" class="mt-1 block w-full text-sm font-normal file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-1.5 file:font-semibold">
                            </label>
                            @error('registration') <p class="-mt-3 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        @endif
                    </div>
                </x-ui.card>
                @error('kyc') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon name="send" /> {{ __('Send for checking') }}</x-ui.button>
                    @if (! $latest) <x-ui.button variant="ghost" wire:click="skip">{{ __('Skip for now') }}</x-ui.button> @endif
                </div>
                <x-apx.sample-notice>
                    {{ __('Your files are encrypted and kept private. Only our KYC officers open them, each opening is recorded, and they compare your selfie with the document by eye: no face recognition. Files of a check that is not accepted are deleted after :kyc_rejected_days days.', ['kyc_rejected_days' => setting('retention.kyc_rejected_days')]) }} <a href="{{ route('privacy') }}">{{ __('Privacy') }}</a>
                </x-apx.sample-notice>
            </form>
        @endif
        @unless ($verified)
            <p class="text-sm text-muted-foreground">
                {{ __('Without a verified identity you can still browse, enquire, book and keep drafts.') }}
                @if ($enforced) {{ __('Publishing listings and profiles, and taking paid work, needs it.') }} @endif
            </p>
        @endunless
    @endif
</div>
