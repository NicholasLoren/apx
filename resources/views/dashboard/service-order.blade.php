@php $own = auth()->user()->grant('service-orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="__('Order ').$order->reference" :heading="false"
    :crumbs="[__('Work') => null, ($own ? __('My service orders') : __('Service orders')) => route('dashboard.service-orders'), $order->reference => null]">
    <livewire:dashboard.service-order-record :order="$order" />
</x-layouts::dashboard>
