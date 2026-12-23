<x-layouts::dashboard :title="__('Geology on the map')" :crumbs="[__('Atlas content') => route('dashboard.atlas'), __('Geology on the map') => null]" :lead="__('Cited mineral occurrences and deposits shown on the atlas map (FR-24). Every change is recorded in the audit log.')">
    <livewire:dashboard.geo-features />
</x-layouts::dashboard>
