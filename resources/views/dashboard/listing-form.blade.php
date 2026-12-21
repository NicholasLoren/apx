@php $title = $listing ? $listing->title : __('New listing'); @endphp
<x-layouts::dashboard :title="$title" :crumbs="['Records' => null, (auth()->user()->grant('listings.browse') === App\Enums\Scope::Own ? __('My listings') : __('Listings')) => route('dashboard.listings')] + ($listing ? [$listing->title => route('dashboard.listings.show', $listing), 'Edit' => null] : [$title => null])"
    :lead="$listing ? null : __('Save a draft at any time. Submit it when the checklist is complete; moderators check it before it goes public.')">
    <livewire:dashboard.listing-form :listing="$listing" />
</x-layouts::dashboard>
