@php $own = auth()->user()->grant('consultations.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? __('My consultations') : __('Consultations')" :crumbs="[__('Work') => null, ($own ? __('My consultations') : __('Consultations')) => null]"
    :lead="$own ? __('Requests you sent and where each one stands. A booked visit shows its time here.') : __('Requests from the booking form. Reply within one working day; move each one through New, Qualified, Booked and Completed or Lost.')">
    <livewire:dashboard.consultations />
</x-layouts::dashboard>
