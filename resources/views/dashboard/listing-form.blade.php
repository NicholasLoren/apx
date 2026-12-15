@php $title = $listing ? $listing->title : 'New listing'; @endphp
<x-layouts::dashboard :title="$title" :crumbs="['Records' => null, (auth()->user()->grant('listings.browse') === App\Enums\Scope::Own ? 'My listings' : 'Listings') => route('dashboard.listings')] + ($listing ? [$listing->title => route('dashboard.listings.show', $listing), 'Edit' => null] : [$title => null])"
    :lead="$listing ? null : 'Save a draft at any time. Submit it when the checklist is complete; moderators check it before it goes public.'">
    <livewire:dashboard.listing-form :listing="$listing" />
</x-layouts::dashboard>
