{{-- FR-73: the agreed terms of an exchange order, to print or save as PDF from the browser. --}}
<x-layouts::app :title="__('Agreement ').$order->reference" noindex bare>
    <article class="mx-auto my-8 max-w-[760px] rounded border border-border bg-card p-8 shadow-panel print:my-0 print:border-0 print:p-0 print:shadow-none">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-4">
            <div>
                <p class="text-sm text-muted-foreground">{{ __(':value exchange', ['value' => config('app.name')]) }}</p>
                <h1 class="text-2xl font-extrabold">{{ __('Order agreement') }}</h1>
            </div>
            <p class="text-right font-mono text-sm">{{ $order->reference }}<br>{{ __('Agreed :apx_date_time', ['apx_date_time' => $order->agreed_at->apxDateTime()]) }}</p>
        </header>

        <dl class="mt-6 grid grid-cols-[180px_1fr] gap-x-6 gap-y-2.5 text-[15px]">
            <dt class="text-muted-foreground">{{ __('Seller') }}</dt><dd>{{ $order->seller?->name ?? 'Deleted account' }}</dd>
            <dt class="text-muted-foreground">{{ __('Buyer') }}</dt><dd>{{ $order->buyer?->name ?? 'Deleted account' }}</dd>
            <dt class="text-muted-foreground">{{ __('Offer') }}</dt><dd>{{ $order->title }}</dd>
            <dt class="text-muted-foreground">{{ __('Quantity') }}</dt><dd>{{ $order->quantityLabel() }}</dd>
            <dt class="text-muted-foreground">{{ __('Price') }}</dt><dd class="font-mono">{{ $order->money($order->price_minor) }} /{{ $order->unit }}</dd>
            <dt class="text-muted-foreground">{{ __('Total') }}</dt><dd class="font-mono font-semibold">{{ $order->money($order->total_minor) }}</dd>
            <dt class="text-muted-foreground">{{ __('Payment') }}</dt><dd>{{ __(':payment_method_name, paid by the buyer to the seller:value', ['payment_method_name' => $order->paymentMethodName(), 'value' => $order->pay_by ? ' by '.$order->pay_by->apxDate() : '']) }}</dd>
            @foreach ($order->payments as $pay)
                <dt class="text-muted-foreground">{{ __('Payment recorded') }}</dt><dd>{{ __(':amount on :value, reference', ['amount' => $pay->amount(), 'value' => $pay->paid_on?->apxDate()]) }} <span class="font-mono">{{ $pay->psp_ref }}</span>: {{ $pay->statusLabel() }}{{ $pay->confirmed_at ? __(', confirmed ').$pay->confirmed_at->apxDate() : '' }}</dd>
            @endforeach
            <dt class="text-muted-foreground">{{ __('Handover') }}</dt><dd>{{ $order->handoverName($order->handover) }}</dd>
            <dt class="text-muted-foreground">{{ __('Inspection') }}</dt><dd>{{ $order->inspection_days ? $order->inspection_days.' '.Str::plural('day', $order->inspection_days).__(' after handover') : __('None') }}</dd>
            @if ($order->terms) <dt class="text-muted-foreground">{{ __('Other conditions') }}</dt><dd class="whitespace-pre-line">{{ $order->terms }}</dd> @endif
            <dt class="text-muted-foreground">{{ __('Status') }}</dt><dd>{{ $order->status->label() }}</dd>
        </dl>

        <p class="mt-8 border-t border-border pt-4 text-[13px] text-muted-foreground">
            {{ __('Both parties accepted these terms on :value; the full negotiation and chat are kept with order :reference. :value2 is not a party to the sale. It records payments the buyer and seller report, but did not hold the money or check it with the bank. Printed :apx_date_time.', ['value' => config('app.name'), 'reference' => $order->reference, 'value2' => config('app.name'), 'apx_date_time' => now()->apxDateTime()]) }}
        </p>
        <p class="mt-4 print:hidden"><x-ui.button onclick="window.print()"><x-ui.icon name="printer" /> {{ __('Print or save as PDF') }}</x-ui.button>
            <a href="{{ route('dashboard.orders.show', $order) }}" class="ml-3 text-sm">{{ __('Back to the order') }}</a></p>
    </article>
</x-layouts::app>
