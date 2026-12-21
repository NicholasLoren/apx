<x-layouts::dashboard :title="__('My profile')" :crumbs="[__('Records') => null, __('My profile') => null]"
    :lead="__('Your expert or company profile in the directory: what you do, where, and your work. Our team reviews it before it is listed. Clients reach you through it.')">
    <livewire:dashboard.profile-form />
</x-layouts::dashboard>
