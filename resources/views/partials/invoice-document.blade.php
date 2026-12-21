{{-- FR-81: the invoice, or receipt once paid, as issued. Seller details are those at the time of issue. --}}
@php $s = $invoice->seller; @endphp
<article class="rounded border border-border bg-card p-8 shadow-panel print:border-0 print:p-0 print:shadow-none">
    <header class="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-4">
        <div>
            <p class="font-bold">{{ $s['legal_name'] ?? config('app.name') }}</p>
            @if ($s['address'] ?? null) <p class="whitespace-pre-line text-sm text-muted-foreground">{{ $s['address'] }}</p> @endif
            @if ($s['tin'] ?? null) <p class="text-sm text-muted-foreground">{{ __('TIN :value', ['value' => $s['tin']]) }}</p> @endif
        </div>
        <div class="text-right">
            <h1 class="text-2xl font-extrabold">{{ $invoice->status === 'paid' ? __('Receipt') : __('Invoice') }}</h1>
            <p class="font-mono text-sm">{{ $invoice->number }}</p>
            <p class="text-sm">{{ __('Issued :apx_date', ['apx_date' => $invoice->issued_on->apxDate()]) }}@if ($invoice->due_on && $invoice->status === 'issued')<br>{{ __('Due :apx_date', ['apx_date' => $invoice->due_on->apxDate()]) }}@endif</p>
            @if ($invoice->status === 'void') <x-ui.badge variant="danger" class="mt-2">{{ __('Void') }}</x-ui.badge> @elseif ($invoice->status === 'paid') <x-ui.badge variant="success" class="mt-2">{{ __('Paid :apx_date', ['apx_date' => $invoice->paid_on->apxDate()]) }}</x-ui.badge> @endif
        </div>
    </header>

    <div class="mt-5 text-[15px]">
        <p class="text-sm text-muted-foreground">{{ __('Billed to') }}</p>
        <p class="font-semibold">{{ $invoice->client_name }}</p>
        @if ($invoice->client_details) <p class="whitespace-pre-line text-sm">{{ $invoice->client_details }}</p> @endif
        @if ($invoice->order) <p class="mt-1 text-sm text-muted-foreground">{{ __('Service order') }} <span class="font-mono">{{ $invoice->order->reference }}</span>: {{ $invoice->order->title }}</p> @endif
    </div>

    <table class="mt-6 w-full text-[15px]">
        <thead><tr class="border-b border-border text-left text-sm text-muted-foreground">
            <th class="py-2 font-semibold">{{ __('Description') }}</th><th class="py-2 text-right font-semibold">{{ __('Qty') }}</th><th class="py-2 text-right font-semibold">{{ __('Unit') }}</th><th class="py-2 text-right font-semibold">{{ __('Amount') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($invoice->lines as $l)
                <tr class="border-b border-border-soft">
                    <td class="py-2 pr-3">{{ $l['description'] }}</td>
                    <td class="py-2 text-right font-mono">{{ rtrim(rtrim(number_format($l['quantity'], 2), '0'), '.') }}</td>
                    <td class="py-2 text-right font-mono">{{ $invoice->money($l['unit_minor']) }}</td>
                    <td class="py-2 text-right font-mono">{{ $invoice->money((int) round($l['quantity'] * $l['unit_minor'])) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="text-right">
            <tr><td colspan="3" class="pt-3 text-muted-foreground">{{ __('Subtotal') }}</td><td class="pt-3 font-mono">{{ $invoice->money($invoice->subtotal_minor) }}</td></tr>
            <tr><td colspan="3" class="text-muted-foreground">{{ $invoice->vat_label }} {{ rtrim(rtrim(number_format($invoice->vat_rate, 1), '0'), '.') }}%</td><td class="font-mono">{{ $invoice->money($invoice->vat_minor) }}</td></tr>
            <tr><td colspan="3" class="pt-1 font-bold">{{ __('Total') }}</td><td class="pt-1 font-mono font-bold">{{ $invoice->money($invoice->total_minor) }}</td></tr>
        </tfoot>
    </table>

    @if ($invoice->status === 'paid')
        <p class="mt-6 text-[15px]">{{ __('Received :value on :apx_date by :value2', ['value' => $invoice->money($invoice->total_minor), 'apx_date' => $invoice->paid_on->apxDate(), 'value2' => strtolower(App\Models\Invoice::METHODS[$invoice->paid_method] ?? $invoice->paid_method)]) }}@if ($invoice->paid_ref){{ __(', reference') }} <span class="font-mono">{{ $invoice->paid_ref }}</span>@endif{{ __('. Thank you.') }}</p>
    @elseif ($invoice->status === 'issued' && ($s['bank_details'] ?? null))
        <div class="mt-6 text-[15px]"><p class="text-sm text-muted-foreground">{{ __('Pay by bank transfer to') }}</p><p class="whitespace-pre-line">{{ $s['bank_details'] }}</p><p class="mt-1 text-sm">{{ __('Quote') }} <span class="font-mono">{{ $invoice->number }}</span> {{ __('as the reference.') }}</p></div>
    @elseif ($invoice->status === 'void')
        <p class="mt-6 text-[15px]">{{ __('This invoice was voided on :apx_date: :void_reason', ['apx_date' => $invoice->voided_at->apxDate(), 'void_reason' => $invoice->void_reason]) }}</p>
    @endif
    @if ($s['footer'] ?? null) <p class="mt-8 border-t border-border pt-4 text-[13px] text-muted-foreground">{{ $s['footer'] }}</p> @endif
</article>
