<x-layouts::dashboard :title="__('Trash')" :crumbs="['Platform' => null, 'Trash' => null]"
    :lead="__('Deleted records can be restored for ').config('privacy.trash_days').__(' days. After that they are erased automatically, including the personal data of deleted accounts.')">
    <livewire:dashboard.trash />
</x-layouts::dashboard>
