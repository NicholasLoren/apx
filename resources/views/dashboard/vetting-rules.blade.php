<x-layouts::dashboard :title="__('Listing checks')" :crumbs="[__('Settings') => route('dashboard.settings'), __('Listing checks') => null]"
    :lead="__('Which checks each kind of listing needs before buyers see it as fully checked. Every change is recorded in the audit log.')">
    <livewire:dashboard.vetting-rules />
</x-layouts::dashboard>
