<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,760px)_minmax(0,1fr)]">
    <div class="grid gap-3">
        @include('partials.invoice-document')
        <p><x-ui.button variant="default" :href="route('dashboard.invoices.print', $invoice)" target="_blank"><x-ui.icon name="printer" /> {{ __('Print or save as PDF') }}</x-ui.button></p>
    </div>
    @php
        $flash = session('payment');
        $badge = ['completed' => 'success', 'failed' => 'danger', 'reversed' => 'danger', 'pending' => 'outline'];
        $aside = $flash || $canPay || $payments->isNotEmpty() || ($finance && $invoice->status !== 'void');
    @endphp
    @if ($aside)
        <aside class="grid gap-4">
            @if ($flash)
                <x-ui.alert :variant="['paid' => 'success', 'failed' => 'danger', 'unapplied' => 'warning'][$flash] ?? 'info'">
                    {{ match ($flash) {
                        'paid' => __('Thank you: your payment arrived and this invoice is now paid. The receipt is on its way by email.'),
                        'failed' => __('The payment did not go through, and nothing was taken. You can try again.'),
                        'unapplied' => __('Your payment arrived, but the team needs to match it to this invoice. They will be in touch.'),
                        default => __('Pesapal has not confirmed the payment yet. This page updates once it does; you do not need to pay again.'),
                    } }}
                </x-ui.alert>
            @endif

            @if ($canPay)
                <x-ui.card :title="__('Pay online')">
                    <p class="mb-3 text-[15px]">{{ __('Pay :amount by card or bank on Pesapal\'s secure page. We never see your card details.', ['amount' => $invoice->money($invoice->total_minor)]) }}</p>
                    @if (setting('payments.environment') !== 'live')
                        <x-ui.alert variant="warning" class="mb-3">{{ __('Test mode: no real money is taken.') }}</x-ui.alert>
                    @endif
                    @error('pay') <p class="mb-3 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                    <x-ui.button wire:click="pay" class="w-full"><x-ui.icon name="credit-card" /> {{ __('Pay :amount', ['amount' => $invoice->money($invoice->total_minor)]) }}</x-ui.button>
                    <p class="mt-2 text-sm text-muted-foreground">{{ __('Or pay by bank transfer with the details on the invoice.') }}</p>
                </x-ui.card>
            @endif

            @if ($payments->isNotEmpty())
                <x-ui.card :title="__('Online payments')" flush>
                    <ul>
                        @foreach ($payments as $p)
                            <li wire:key="op-{{ $p->id }}" class="grid gap-1 border-b border-border-soft px-[15px] py-3 text-sm last:border-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge :variant="$badge[$p->status] ?? 'outline'">{{ __(App\Models\OnlinePayment::STATUSES[$p->status] ?? $p->status) }}</x-ui.badge>
                                    <span class="font-semibold">{{ $p->money($p->paid_minor ?? $p->amount_minor) }}</span>
                                    <span class="text-muted-foreground">{{ $p->created_at->apxDateTime() }}</span>
                                    @if ($p->environment !== 'live') <x-ui.badge variant="outline">{{ __('Test') }}</x-ui.badge> @endif
                                </div>
                                @if ($p->method || $p->confirmation_code)
                                    <p class="text-muted-foreground">{{ trim($p->method.' '.$p->account) }}@if ($p->confirmation_code) · {{ __('Pesapal code :code', ['code' => $p->confirmation_code]) }}@endif</p>
                                @endif
                                @if ($p->problem && ($finance || $p->status === 'failed')) <p class="text-muted-foreground">{{ $p->problem }}</p> @endif
                                @if ($p->refund_requested_at)
                                    <p class="text-muted-foreground">{{ __('Refund of :amount requested :date.', ['amount' => $p->money($p->refund_minor), 'date' => $p->refund_requested_at->apxDate()]) }}</p>
                                @elseif ($refunds && $p->refundable())
                                    @if ($refundId === $p->id)
                                        <form wire:submit="refund" class="mt-1 grid gap-2">
                                            <x-ui.field :label="__('Why refund it')" for="op-note" :error="$errors->first('refundNote')"><x-ui.input id="op-note" wire:model="refundNote" maxlength="250" /></x-ui.field>
                                            <div class="flex gap-2">
                                                <x-ui.button type="submit" size="sm" variant="destructive">{{ __('Ask Pesapal to refund :amount', ['amount' => $p->money($p->paid_minor ?? $p->amount_minor)]) }}</x-ui.button>
                                                <x-ui.button size="sm" variant="ghost" wire:click="$set('refundId', null)">{{ __('Cancel') }}</x-ui.button>
                                            </div>
                                        </form>
                                    @else
                                        <p><x-ui.button size="sm" variant="ghost-danger" wire:click="startRefund({{ $p->id }})">{{ __('Refund') }}</x-ui.button></p>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($payments->contains('status', 'pending'))
                        <div class="border-t border-border-soft px-[15px] py-3"><x-ui.button size="sm" variant="default" wire:click="checkPayments">{{ __('Check with Pesapal now') }}</x-ui.button></div>
                    @endif
                </x-ui.card>
            @endif

            @if ($finance && $invoice->status !== 'void')
            @if ($invoice->status === 'issued')
                <x-ui.card :title="__('Record the payment')">
                    <form wire:submit="recordPayment" class="grid gap-3">
                        <x-ui.field :label="__('Money arrived on')" for="iv-on" :error="$errors->first('paidOn')"><x-ui.input id="iv-on" type="date" wire:model="paidOn" max="{{ today()->toDateString() }}" /></x-ui.field>
                        <x-ui.field :label="__('How')" for="iv-m" :error="$errors->first('paidMethod')"><x-ui.select id="iv-m" wire:model="paidMethod" :options="App\Models\Invoice::METHODS" /></x-ui.field>
                        <x-ui.field :label="__('Bank or card reference')" for="iv-ref"><x-ui.input id="iv-ref" wire:model="paidRef" maxlength="120" /></x-ui.field>
                        <x-ui.button type="submit" size="sm">{{ __('Mark paid') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
            <details class="rounded border border-border bg-card p-[15px] shadow-panel">
                <summary class="cursor-pointer font-semibold">{{ __('Void this :value', ['value' => $invoice->status === 'paid' ? 'receipt' : 'invoice']) }}</summary>
                <div class="mt-3 grid gap-3">
                    <p class="text-sm text-muted-foreground">{{ __('Voiding keeps the number and the record. Issue a new invoice if something was wrong.') }}
                        @if ($invoice->status === 'paid') {{ __('Voiding does not give the money back: refund the client first, under Online payments if they paid through Pesapal, or by bank.') }} @endif</p>
                    <x-ui.field :label="__('Why')" for="iv-void" :error="$errors->first('voidReason')"><x-ui.input id="iv-void" wire:model="voidReason" maxlength="500" /></x-ui.field>
                    <x-ui.button size="sm" variant="ghost-danger" wire:click="void">{{ __('Void it') }}</x-ui.button>
                </div>
            </details>
            @endif
        </aside>
    @endif
</div>
