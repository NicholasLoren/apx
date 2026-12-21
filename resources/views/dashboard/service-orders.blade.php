@php $own = auth()->user()->grant('service-orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? __('My service orders') : __('Service orders')" :crumbs="[__('Work') => null, ($own ? __('My service orders') : __('Service orders')) => null]"
    :lead="__('Work ordered through :value: packages, experts hired and work from consultations. Each order has its timeline, deliveries and review.', ['value' => config('app.name')])">
    <livewire:dashboard.service-orders />
</x-layouts::dashboard>
