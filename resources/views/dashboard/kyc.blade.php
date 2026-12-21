<x-layouts::dashboard :title="__('KYC checks')" :crumbs="['Work' => null, 'KYC checks' => null]"
    :lead="__('Identity checks waiting for a decision. Compare by eye; every file opened is recorded.')">
    <livewire:dashboard.kyc-review />
</x-layouts::dashboard>
