<x-layouts::dashboard :title="__('Backups')" :crumbs="[__('Platform') => null, __('Backups') => null]"
    :lead="__('Daily encrypted copies of the database and uploaded files. A backup can only be read with BACKUP_KEY, which is kept off this server.')">
    <livewire:dashboard.backups />
</x-layouts::dashboard>
