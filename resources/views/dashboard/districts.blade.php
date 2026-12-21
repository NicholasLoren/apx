<x-layouts::dashboard :title="__('Districts')" :crumbs="['Settings' => route('dashboard.settings'), 'Districts' => null]" :lead="__('Correct district names, regions, web addresses and map points (FR-120). Every change is recorded in the audit log.')">
    <livewire:dashboard.districts />
</x-layouts::dashboard>
