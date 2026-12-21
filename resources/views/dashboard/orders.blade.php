@php $own = auth()->user()->grant('orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? __('My trades') : __('Exchange orders')" :crumbs="[__('Work') => null, ($own ? __('My trades') : __('Exchange orders')) => null]"
    :lead="__('Exchange orders: each one has its terms, its payment, its steps and a chat between buyer and seller. Buyers pay sellers by bank transfer or card and record it here.')">
    <livewire:dashboard.orders />
</x-layouts::dashboard>
