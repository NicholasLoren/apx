<x-layouts::dashboard :title="__('Users')" :crumbs="['People' => null, 'Users' => null]"
    :lead="__('Everyone with an account. Open a person to see how they sign in; change roles, suspend or move to the trash from the … menu.')">
    <livewire:dashboard.users />
</x-layouts::dashboard>
