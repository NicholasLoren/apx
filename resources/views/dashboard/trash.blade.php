<x-layouts::dashboard title="Trash" :crumbs="['Platform' => null, 'Trash' => null]"
    :lead="'Deleted records can be restored for '.config('privacy.trash_days').' days. After that they are erased automatically, including the personal data of deleted accounts.'">
    <livewire:dashboard.trash />
</x-layouts::dashboard>
