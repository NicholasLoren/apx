<x-layouts::app :title="__('Marketplace: ore, tailings, claims and equipment')"
    :description="__('Buy, sell, lease or partner on Ugandan ore, concentrate, tailings, mining claims and equipment. Every listing is checked by a moderator.')">
    <x-apx.page-header :title="__('Marketplace')" :eyebrow="__('Buy, sell, lease or partner')"
        :lead="__('Ore, tailings, mines, claims and equipment. Every listing is checked by our moderators before it goes live.')">
        <x-slot:actions>
            @if (auth()->user()?->can('listings.create'))
                <x-ui.button :href="route('dashboard.listings.create')">{{ __('New listing') }}</x-ui.button>
            @else
                <x-ui.button :href="auth()->check() ? route('dashboard') : sign_up_url()" ping>{{ __('List for free') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-apx.page-header>

    @if (session('status'))
        <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-4"><x-ui.alert variant="success">{{ session('status') }}</x-ui.alert></div>
    @endif

    <livewire:marketplace.browse />
</x-layouts::app>
