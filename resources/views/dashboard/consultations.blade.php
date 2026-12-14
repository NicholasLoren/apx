@php $own = auth()->user()->grant('consultations.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? 'My consultations' : 'Consultations'" :crumbs="['Work' => null, ($own ? 'My consultations' : 'Consultations') => null]"
    :lead="$own ? 'Requests you sent and where each one stands. A booked visit shows its time here.' : 'Requests from the booking form. Reply within one working day; move each one through New, Qualified, Booked and Completed or Lost.'">
    <livewire:dashboard.consultations />
</x-layouts::dashboard>
