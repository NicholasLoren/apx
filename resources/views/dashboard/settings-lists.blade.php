@php [$label, $about] = App\Support\Lists\Lists::LISTS[$list]; @endphp
<x-layouts::dashboard :title="$label" :lead="$about.__(' Every change is recorded in the audit log.')" :crumbs="[__('Settings') => route('dashboard.settings'), __('Dropdown lists') => null, $label => null]">
    <livewire:dashboard.list-editor :list="$list" />
</x-layouts::dashboard>
