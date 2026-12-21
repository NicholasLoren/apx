<x-layouts::dashboard :title="__('Audit log')" :crumbs="['Platform' => null, 'Audit log' => null]"
    :lead="__('Who did what, and when. Entries are permanent; network details are cleared after 90 days.')">
    <livewire:dashboard.audit-log />
</x-layouts::dashboard>
