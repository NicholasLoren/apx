<x-layouts::dashboard :title="__('Profile review')" :crumbs="[__('Work') => null, __('Profile review') => null]"
    :lead="__('Expert and company profiles waiting for review, and live ones changed since. Every decision is recorded in the audit log and its owner is told.')">
    <livewire:dashboard.profile-review />
</x-layouts::dashboard>
