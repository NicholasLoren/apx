@php $own = auth()->user()->grant('orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? 'My orders' : 'Orders'" :crumbs="['Work' => null, ($own ? 'My orders' : 'Orders') => null]"
    lead="Exchange orders: each one has its terms, its steps and a chat between buyer and seller. Payment is arranged between the two of you for now.">
    <livewire:dashboard.orders />
</x-layouts::dashboard>
