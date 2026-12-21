<x-layouts::app :title="__('Equipment suppliers')" :description="__('Suppliers of mining equipment in Uganda: drills, crushers, pumps, processing plant and spares, with what each lists on the marketplace.')">
    <x-apx.page-header :title="__('Equipment suppliers')" :eyebrow="__('Marketplace')"
        :lead="__('Businesses that sell or hire out mining equipment. Each profile is reviewed by our team; their products are equipment listings, moderated like every listing.')" />
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12">
        <livewire:suppliers.browse />
    </div>
</x-layouts::app>
