@php [$label, $about] = App\Support\Settings\Catalogue::GROUPS[$group]; @endphp
<x-layouts::dashboard :title="$label" :lead="$about" :crumbs="[__('Settings') => route('dashboard.settings'), $label => null]">
    <livewire:dashboard.settings :group="$group" />
</x-layouts::dashboard>
