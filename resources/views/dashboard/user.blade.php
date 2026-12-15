<x-layouts::dashboard :title="$user->name" :heading="false"
    :crumbs="['People' => null] + (auth()->user()->can('users.browse') ? ['Users' => route('dashboard.users')] : []) + [$user->name => null]">
    <livewire:dashboard.user-record :user="$user" />
</x-layouts::dashboard>
