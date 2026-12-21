<x-layouts::dashboard :title="__('Issue an invoice')" :crumbs="['Service orders' => route('dashboard.service-orders'), $order->reference => route('dashboard.service-orders.show', $order), 'Invoice' => null]">
    <livewire:dashboard.invoice-form :order="$order" />
</x-layouts::dashboard>
