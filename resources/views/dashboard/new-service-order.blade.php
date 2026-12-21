<x-layouts::dashboard :title="__('New service order')" :crumbs="['Work' => null, 'Service orders' => route('dashboard.service-orders'), 'New' => null]"
    :lead="__('Order a package or describe the work you need. The team, or the expert it goes to, replies on the order with a price and date.')">
    <livewire:dashboard.new-service-order />
</x-layouts::dashboard>
