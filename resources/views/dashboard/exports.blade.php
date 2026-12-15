<x-layouts::dashboard title="My exports" :crumbs="['My exports' => null]"
    lead="Big list exports are prepared in the background and kept here for {{ setting('exports.keep_days') }} days. Only you can download yours.">
    <livewire:dashboard.exports />
</x-layouts::dashboard>
