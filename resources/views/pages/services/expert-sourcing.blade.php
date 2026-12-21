{{-- FR-100: Solutions → Expert sourcing. APXTRACT sources, interviews and shortlists the people for the job. Text from Dashboard → Pages (FR-122). --}}
<x-layouts::app :title="$page->title" :description="$page->summary">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Services') => route('services.index'), $page->title => null]" />
    </div>

    <x-apx.page-header :title="$page->title" :eyebrow="__('Solutions')" :lead="$page->summary"
        class="!pt-5 !pb-6">
        <x-slot:actions>
            <x-ui.button href="#book" ping>{{ __('Schedule a call') }}</x-ui.button>
            <x-ui.button variant="default" :href="route('experts')">{{ __('Browse experts') }}</x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="apx-prose">{!! $page->html() !!}</div>

        <x-ui.card id="book" :title="__('Schedule a call')" class="scroll-mt-24 lg:sticky lg:top-24">
            <livewire:consultations.request-form source="service:expert-sourcing" preselect="expert-sourcing" />
        </x-ui.card>
    </div>
</x-layouts::app>
