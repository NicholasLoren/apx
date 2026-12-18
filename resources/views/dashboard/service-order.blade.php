@php $own = auth()->user()->grant('service-orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="'Order '.$order->reference" :heading="false"
    :crumbs="['Work' => null, ($own ? 'My service orders' : 'Service orders') => route('dashboard.service-orders'), $order->reference => null]">
    <livewire:dashboard.service-order-record :order="$order" />
</x-layouts::dashboard>
