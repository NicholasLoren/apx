<x-layouts::dashboard :title="__('Invitations')" :crumbs="[__('People') => null, __('Invitations') => null]"
    :lead="__('Staff and admin accounts join by invitation only. Links work once and expire after 7 days; revoking one stops it working.')">
    <livewire:dashboard.invitations />
</x-layouts::dashboard>
