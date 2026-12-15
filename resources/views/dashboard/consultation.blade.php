@php $own = auth()->user()->grant('consultations.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="'Consultation #'.$consultation->id" :heading="false"
    :crumbs="['Work' => null, ($own ? 'My consultations' : 'Consultations') => route('dashboard.consultations'), '#'.$consultation->id => null]">
    <livewire:dashboard.consultation-record :consultation="$consultation" />
</x-layouts::dashboard>
