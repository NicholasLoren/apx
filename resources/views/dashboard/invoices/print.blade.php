<x-layouts::app :title="__('Invoice ').$invoice->number" noindex bare>
    <div class="mx-auto my-8 max-w-[760px] print:my-0">
        @include('partials.invoice-document')
        <p class="mt-4 print:hidden"><x-ui.button onclick="window.print()"><x-ui.icon name="printer" /> {{ __('Print or save as PDF') }}</x-ui.button>
            <a href="{{ route('dashboard.invoices.show', $invoice) }}" class="ml-3 text-sm">{{ __('Back') }}</a></p>
    </div>
</x-layouts::app>
