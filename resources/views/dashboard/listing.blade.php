<x-layouts::dashboard :title="$listing->title" :heading="false"
    :crumbs="['Records' => null, (auth()->user()->grant('listings.browse') === App\Enums\Scope::Own ? 'My listings' : 'Listings') => route('dashboard.listings'), $listing->title => null]">
    <livewire:dashboard.listing-record :listing="$listing" />
</x-layouts::dashboard>
