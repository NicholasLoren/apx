@php $own = auth()->user()->grant('orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="'Order '.$order->reference" :heading="false"
    :crumbs="['Work' => null, ($own ? 'My trades' : 'Exchange orders') => route('dashboard.orders'), $order->reference => null]">
    <livewire:dashboard.order-record :order="$order" />
</x-layouts::dashboard>
