<div class="grid gap-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['online' => __('Online (Pesapal)'), 'recorded' => __('Recorded by buyers')] as $key => $label)
                <button type="button" wire:click="$set('source', '{{ $key }}')" aria-pressed="{{ $source === $key ? 'true' : 'false' }}"
                        class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
            @endforeach
        </div>
        @if ($online && $month->isNotEmpty())
            <p class="text-sm">{{ __('Paid online this month:') }}
                @foreach ($month as $m) <b class="font-mono">{{ App\Support\Format::money((int) $m->total, $m->currency) }}</b> ({{ $m->n }})@if (! $loop->last), @endif @endforeach
            </p>
        @endif
    </div>

    <div class="flex flex-wrap items-end gap-3">
        <x-ui.search id="pay-search" class="w-full sm:w-72" :label="$online ? __('Reference, confirmation code or payer') : __('Bank reference or payer')" wire:model.live.debounce.300ms="q" />
        <x-ui.field :label="__('Status')" for="pay-status" class="w-full sm:w-56">
            <x-ui.select id="pay-status" wire:model.live="status" :options="['all' => __('All')] + collect($statuses)->map(fn ($s) => __($s))->all()" />
        </x-ui.field>
        @if ($online && $waiting)
            <x-ui.button variant="default" wire:click="checkAll" wire:loading.attr="disabled" wire:target="checkAll" class="sm:ml-auto">
                <x-ui.icon name="refresh-cw" /> {{ trans_choice('Check :count waiting payment with Pesapal|Check :count waiting payments with Pesapal', $waiting) }}
            </x-ui.button>
        @endif
    </div>

    <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
        @forelse ($rows as $p)
            @php
                $for = $p->payable;
                $link = match (true) {
                    $for instanceof App\Models\Invoice => [route('dashboard.invoices.show', $for), $for->number],
                    $for instanceof App\Models\Order => [route('dashboard.orders.show', $for), $for->reference],
                    default => null,
                };
            @endphp
            <div wire:key="pay-{{ $source }}-{{ $p->id }}" class="grid gap-1 border-b border-border-soft px-[15px] py-3 last:border-0 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center sm:gap-4">
                <span class="min-w-0">
                    <b>{{ $p->user?->name ?? __('Deleted account') }}</b>
                    @if ($online)
                        <x-ui.badge :variant="match ($p->status) { 'completed' => $p->unapplied() ? 'danger' : 'success', 'failed', 'reversed' => 'danger', default => 'claim' }">{{ __(App\Models\OnlinePayment::STATUSES[$p->status] ?? $p->status) }}</x-ui.badge>
                        @if ($p->unapplied()) <x-ui.badge variant="danger">{{ __('Not applied') }}</x-ui.badge> @endif
                        @if ($p->refund_requested_at) <x-ui.badge variant="outline">{{ __('Refund asked') }}</x-ui.badge> @endif
                        @if ($p->environment === 'sandbox') <x-ui.badge variant="outline">{{ __('Sandbox') }}</x-ui.badge> @endif
                    @else
                        <x-ui.badge :variant="match ($p->status) { 'confirmed' => 'success', 'not_received' => 'danger', 'refunded' => 'outline', default => 'claim' }">{{ $p->statusLabel() }}</x-ui.badge>
                    @endif
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">
                        @if ($link) <a href="{{ $link[0] }}" wire:navigate class="font-mono">{{ $link[1] }}</a> · @endif
                        @if ($online)
                            <span class="font-mono">{{ $p->reference }}</span>
                            @if ($p->method) · {{ $p->method }}@if ($p->account) {{ $p->account }}@endif @endif
                            @if ($p->confirmation_code) · {{ __('code :code', ['code' => $p->confirmation_code]) }} @endif
                            · {{ $p->created_at->apxDate() }}
                            @if ($p->checked_at) · {{ __('checked :when', ['when' => $p->checked_at->diffForHumans()]) }} @endif
                        @else
                            {{ $p->methodName() }}
                            @if ($p->psp_ref) · <span class="font-mono">{{ $p->psp_ref }}</span> @endif
                            · {{ ($p->paid_on ?? $p->created_at)->apxDate() }}
                            @if ($p->reject_reason) · {{ $p->reject_reason }} @endif
                        @endif
                    </span>
                    @if ($online && $p->problem) <span class="mt-0.5 block text-[13px] text-destructive">{{ $p->problem }}</span> @endif
                </span>
                <span class="text-sm sm:text-right">
                    <b class="font-mono">{{ $online ? $p->money() : $p->amount() }}</b>
                    @if ($online && $p->paid_minor !== null && ($p->paid_minor !== $p->amount_minor || ($p->paid_currency && $p->paid_currency !== $p->currency)))
                        <span class="block text-[13px] text-destructive">{{ __('Pesapal says :amount', ['amount' => App\Support\Format::money($p->paid_minor, $p->paid_currency ?? $p->currency)]) }}</span>
                    @endif
                </span>
                <span>
                    @if ($online && $p->status === 'pending' && $p->tracking_id)
                        <x-ui.button size="sm" variant="default" wire:click="check({{ $p->id }})" wire:loading.attr="disabled" wire:target="check({{ $p->id }})">{{ __('Check now') }}</x-ui.button>
                    @endif
                </span>
            </div>
        @empty
            <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('No payments.') }}</p>
        @endforelse
    </div>
    @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
    <p class="text-sm text-muted-foreground">{{ __('Online payments are checked with Pesapal when it notifies us, when the payer comes back, and every 10 minutes for 3 days. A payment still waiting after that was most likely abandoned on Pesapal\'s page. Refunds are asked from the invoice or the order.') }}</p>
</div>
