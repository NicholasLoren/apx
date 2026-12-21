<x-layouts::dashboard :title="__('My exports')" :crumbs="[__('My exports') => null]"
    :lead="__('Big list exports are prepared in the background and kept here for :keep_days days. Only you can download yours.', ['keep_days' => setting('exports.keep_days')])">
    <livewire:dashboard.exports />
</x-layouts::dashboard>
