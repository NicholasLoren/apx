<x-layouts::dashboard :title="$brief->title" :crumbs="[__('Sourcing briefs') => route('dashboard.sourcing'), $brief->reference => null]">
    <livewire:dashboard.sourcing-brief-record :brief="$brief" />
</x-layouts::dashboard>
