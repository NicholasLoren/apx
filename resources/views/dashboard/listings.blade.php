@php $own = auth()->user()->grant('listings.browse') === App\Enums\Scope::Own; @endphp
<x-layouts::dashboard :title="$own ? __('My listings') : __('Listings')" :crumbs="[__('Records') => null, ($own ? __('My listings') : __('Listings')) => null]"
    :lead="$own ? __('What you have listed on the marketplace and where each listing stands. Moderators check every listing before it goes public.') : __('Every marketplace listing, in any state.')">
    <livewire:dashboard.listings />
</x-layouts::dashboard>
