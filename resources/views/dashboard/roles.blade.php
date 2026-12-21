<x-layouts::dashboard :title="__('Roles and permissions')" :crumbs="[__('People') => null, __('Roles and permissions') => null]"
    :lead="__('A role is a set of permissions. Screens and buttons check permissions, never role names. A person can hold several roles and gets the widest grant of each.')">
    <livewire:dashboard.roles />
</x-layouts::dashboard>
