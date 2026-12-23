<div class="grid gap-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['pending' => __('To send'), 'sent' => __('Sent'), 'cancelled' => __('Cancelled'), 'all' => __('All')] as $key => $label)
                <button type="button" wire:click="$set('status', '{{ $key }}')" aria-pressed="{{ $status === $key ? 'true' : 'false' }}"
                        class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
            @endforeach
        </div>
        @if ($totals->isNotEmpty())
            <p class="text-sm">{{ __('To send:') }}
                @foreach ($totals as $t) <b class="font-mono">{{ App\Support\Format::money((int) $t->total, $t->currency) }}</b> ({{ $t->n }})@if (! $loop->last), @endif @endforeach
            </p>
        @endif
    </div>

    <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
        @forelse ($payouts as $p)
            @php $details = $bank($p); @endphp
            <div wire:key="po-{{ $p->id }}" class="border-b border-border-soft px-[15px] py-3 last:border-0">
                <div class="grid gap-1 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center sm:gap-4">
                    <span class="min-w-0">
                        <b>{{ $p->user?->name ?? __('Deleted account') }}</b>
                        <x-ui.badge :variant="match ($p->status) { 'sent' => 'success', 'cancelled' => 'outline', default => $p->overdue() ? 'danger' : 'claim' }">{{ $p->overdue() ? __('Overdue') : $p->statusLabel() }}</x-ui.badge>
                        <span class="mt-0.5 block text-[13px] text-muted-foreground">
                            <span class="font-mono">{{ $p->reference }}</span> ·
                            @if ($p->payable instanceof App\Models\Order)
                                <a href="{{ route('dashboard.orders.show', $p->payable) }}" wire:navigate class="font-mono">{{ $p->payable->reference }}</a>
                            @elseif ($p->payable)
                                <a href="{{ route('dashboard.service-orders.show', $p->payable) }}" wire:navigate class="font-mono">{{ $p->payable->reference }}</a>
                            @endif
                            · @if ($p->status === 'sent') {{ __('sent :date by :name, ref :ref', ['date' => $p->sent_at->apxDate(), 'name' => $p->sender?->name ?? '—', 'ref' => $p->sent_reference]) }}
                              @elseif ($p->status === 'cancelled') {{ $p->cancel_reason }}
                              @else {{ __('due :date', ['date' => $p->due_at?->apxDate()]) }} @endif
                        </span>
                    </span>
                    <span class="text-sm sm:text-right">
                        <b class="font-mono">{{ $p->money($p->amount_minor) }}</b>
                        @if ($p->commission_minor) <span class="block text-[13px] text-muted-foreground">{{ __(':gross less :commission commission', ['gross' => $p->money($p->gross_minor), 'commission' => $p->money($p->commission_minor)]) }}</span> @endif
                    </span>
                    @if ($canSend && $p->status === 'pending' && $openId !== $p->id)
                        <span class="flex gap-1">
                            <x-ui.button size="sm" wire:click="open({{ $p->id }}, 'send')">{{ __('Record sent') }}</x-ui.button>
                            <x-ui.button size="sm" variant="ghost" wire:click="open({{ $p->id }}, 'cancel')">{{ __('Cancel') }}</x-ui.button>
                        </span>
                    @endif
                </div>
                @if ($canSend && $p->status === 'pending')
                    <div class="mt-2 rounded border border-border-soft bg-card-head p-3 text-sm">
                        @if ($details)
                            <p class="text-[13px] font-semibold text-muted-foreground">{{ __('Pay to') }}</p>
                            <p class="font-mono">{{ $details['account_name'] }} · {{ $details['bank'] }}@if ($details['branch'] ?? null), {{ $details['branch'] }}@endif · {{ $details['account_number'] }}@if ($details['swift'] ?? null) · {{ __('SWIFT :code', ['code' => $details['swift']]) }}@endif</p>
                        @else
                            <p class="text-destructive">{{ __('No bank details yet. The payee was asked to add them in My money.') }}</p>
                        @endif
                    </div>
                @endif
                @if ($openId === $p->id && $action === 'send')
                    <form wire:submit="send" class="mt-3 grid gap-2 sm:grid-cols-[200px_minmax(0,1fr)_auto] sm:items-end">
                        <x-ui.field :label="__('How')" for="po-method"><x-ui.select id="po-method" wire:model="method" :options="['bank-transfer' => __('Bank transfer'), 'other' => __('Other')]" /></x-ui.field>
                        <x-ui.field :label="__('Bank reference')" for="po-ref" :error="$errors->first('sentReference')"><x-ui.input id="po-ref" wire:model="sentReference" maxlength="120" :invalid="$errors->has('sentReference')" /></x-ui.field>
                        <x-ui.button type="submit" size="sm">{{ __('Record sent') }}</x-ui.button>
                    </form>
                @elseif ($openId === $p->id && $action === 'cancel')
                    <form wire:submit="cancel" class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                        <x-ui.field :label="__('Why cancel')" for="po-why" :error="$errors->first('cancelReason')"><x-ui.input id="po-why" wire:model="cancelReason" maxlength="500" :invalid="$errors->has('cancelReason')" /></x-ui.field>
                        <x-ui.button type="submit" size="sm" variant="destructive">{{ __('Cancel payout') }}</x-ui.button>
                    </form>
                @endif
            </div>
        @empty
            <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ $status === 'pending' ? __('Nothing to send.') : __('No payouts.') }}</p>
        @endforelse
    </div>
    @if ($payouts->hasPages()) <x-ui.pager :rows="$payouts" :sizes="false" /> @endif
    <p class="text-sm text-muted-foreground">{{ __('Pesapal settles collected money to APXTRACT\'s bank account; it cannot pay sellers. Send each payout from that account, then record the bank\'s reference here.') }}</p>
</div>
