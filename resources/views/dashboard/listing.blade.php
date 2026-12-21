<x-layouts::dashboard :title="$listing->title" :heading="false"
    :crumbs="[__('Records') => null, (auth()->user()->grant('listings.browse') === App\Enums\Scope::Own ? __('My listings') : __('Listings')) => route('dashboard.listings'), $listing->title => null]">
    <livewire:dashboard.listing-record :listing="$listing" />
</x-layouts::dashboard>
