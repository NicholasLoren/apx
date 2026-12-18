@php $own = auth()->user()->grant('service-orders.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? 'My service orders' : 'Service orders'" :crumbs="['Work' => null, ($own ? 'My service orders' : 'Service orders') => null]"
    lead="Work ordered through {{ config('app.name') }}: packages, experts hired and work from consultations. Each order has its timeline, deliveries and review.">
    <livewire:dashboard.service-orders />
</x-layouts::dashboard>
