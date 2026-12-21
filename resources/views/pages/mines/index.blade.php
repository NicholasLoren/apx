<x-layouts::app :title="__('Mines register')" :description="__('Mines in Uganda whose owners agreed to be listed, by mineral and district, with their listings on the marketplace.')">
    <x-apx.page-header :title="__('Mines register')" :eyebrow="__('Marketplace')"
        :lead="__('Mines whose owners agreed to be listed, whether or not anything is for sale. We add each one with the owner\'s recorded consent, and show the operator and the exact location only where they agreed.')" />
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12">
        <livewire:mines.browse />
    </div>
</x-layouts::app>
