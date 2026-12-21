<x-layouts::dashboard :title="($invoice->status === 'paid' ? __('Receipt ') : __('Invoice ')).$invoice->number" :crumbs="[__('Invoices') => route('dashboard.invoices'), $invoice->number => null]">
    <livewire:dashboard.invoice-record :invoice="$invoice" />
</x-layouts::dashboard>
