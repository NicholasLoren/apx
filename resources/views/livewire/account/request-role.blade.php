@php
    $variant = ['pending' => 'primary', 'approved' => 'success', 'rejected' => 'danger'];
    $why = [
        'professional' => 'Geologist, surveyor, lawyer or other specialist: a public profile clients can book.',
        'company' => 'A firm with a profile and a team.',
        'lister' => 'Sell ore, tailings, claims or equipment on the marketplace.',
    ];
@endphp

<x-ui.card :title="__('Work on APXTRACT')" id="request-role">
    @if ($requests->isNotEmpty())
        <ul class="mb-5 divide-y divide-border-soft rounded border border-border-soft">
            @foreach ($requests as $req)
                <li class="px-3 py-2.5 text-[15px]">
                    <span class="flex items-center gap-2">
                        <span class="font-semibold">{{ $req->role->label() }}</span>
                        <x-ui.badge :variant="$variant[$req->status]">{{ ucfirst($req->status) }}</x-ui.badge>
                        <span class="ml-auto text-sm text-muted-foreground">{{ $req->created_at->apxDate() }}</span>
                    </span>
                    @if ($req->status === 'rejected' && $req->reason)
                        <span class="mt-1 block text-sm text-muted-foreground">{{ __('Reason: :reason', ['reason' => $req->reason]) }}</span>
                    @elseif ($req->status === 'pending')
                        <span class="mt-1 block text-sm text-muted-foreground">{{ __('Our team usually decides within two working days.') }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($sent)
        <x-ui.alert variant="success" role="status" class="mb-5">{{ __('Request sent. We will email you when our team has decided.') }}</x-ui.alert>
    @endif

    @if ($available)
        <form wire:submit="submit" class="space-y-4" novalidate>
            <fieldset>
                <legend class="text-[15px] font-semibold">{{ __('I want to join as') }}</legend>
                <div class="mt-2 grid gap-2">
                    @foreach ($available as $r)
                        <label class="flex cursor-pointer items-start gap-3 rounded border border-border px-3 py-2.5 has-checked:border-link has-checked:bg-link/5">
                            <input type="radio" name="role" value="{{ $r->value }}" wire:model="role" class="mt-1 size-[18px] accent-link">
                            <span><span class="block font-semibold">{{ $r->label() }}</span><span class="block text-sm text-muted-foreground">{{ $why[$r->value] ?? $r->describe() }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('role') <p class="mt-2 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
            </fieldset>
            <x-ui.field :label="__('About your work')" for="role-note" :hint="__('Your field, company or what you plan to list. Staff read this before deciding.')">
                <x-ui.textarea id="role-note" wire:model="note" rows="3" :invalid="$errors->has('note')" aria-describedby="role-note-hint role-note-error" />
            </x-ui.field>
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="submit">{{ __('Send request') }}</x-ui.button>
            <p class="text-sm text-muted-foreground">{{ __('Professionals, companies and listers also complete an identity check (KYC) before going live.') }}</p>
        </form>
    @elseif ($requests->isEmpty())
        <p class="text-[15px] text-muted-foreground">{{ __('You already hold every role you can request.') }}</p>
    @endif
</x-ui.card>
