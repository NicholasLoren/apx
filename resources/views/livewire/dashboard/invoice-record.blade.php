<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,760px)_minmax(0,1fr)]">
    <div class="grid gap-3">
        @include('partials.invoice-document')
        <p><x-ui.button variant="default" :href="route('dashboard.invoices.print', $invoice)" target="_blank"><x-ui.icon name="printer" /> {{ __('Print or save as PDF') }}</x-ui.button></p>
    </div>
    @if ($finance && $invoice->status !== 'void')
        <aside class="grid gap-4">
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
                    <p class="text-sm text-muted-foreground">{{ __('Voiding keeps the number and the record. Issue a new invoice if something was wrong.@if ($invoice->status === \'paid\') Refund the client yourself first: refunds through a payment partner come later.@endif') }}</p>
                    <x-ui.field :label="__('Why')" for="iv-void" :error="$errors->first('voidReason')"><x-ui.input id="iv-void" wire:model="voidReason" maxlength="500" /></x-ui.field>
                    <x-ui.button size="sm" variant="ghost-danger" wire:click="void">{{ __('Void it') }}</x-ui.button>
                </div>
            </details>
        </aside>
    @endif
</div>
