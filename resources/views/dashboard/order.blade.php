@php $own = auth()->user()->grant('orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="__('Order ').$order->reference" :heading="false"
    :crumbs="[__('Work') => null, ($own ? __('My trades') : __('Exchange orders')) => route('dashboard.orders'), $order->reference => null]">
    <livewire:dashboard.order-record :order="$order" />
</x-layouts::dashboard>
