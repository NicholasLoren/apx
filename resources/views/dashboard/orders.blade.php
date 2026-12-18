@php $own = auth()->user()->grant('orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? 'My trades' : 'Exchange orders'" :crumbs="['Work' => null, ($own ? 'My trades' : 'Exchange orders') => null]"
    lead="Exchange orders: each one has its terms, its payment, its steps and a chat between buyer and seller. Buyers pay sellers by bank transfer or card and record it here.">
    <livewire:dashboard.orders />
</x-layouts::dashboard>
