{{-- FR-90: Solutions → Project management. A dedicated project manager as an extension of the client's team. Text from Dashboard → Pages (FR-122). --}}
<x-layouts::app :title="$page->title" :description="$page->summary">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Services') => route('services.index'), $page->title => null]" />
    </div>

    <x-apx.page-header :title="$page->title" :eyebrow="__('Solutions')" :lead="$page->summary"
        class="!pt-5 !pb-6">
        <x-slot:actions>
            <x-ui.button href="#book" ping>{{ __('Book a consultation') }}</x-ui.button>
            <x-ui.button variant="default" :href="route('services.index')">{{ __('See all services') }}</x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="apx-prose">{!! $page->html() !!}</div>

        <x-ui.card id="book" :title="__('Book a consultation')" class="scroll-mt-24 lg:sticky lg:top-24">
            <livewire:consultations.request-form source="service:project-management" preselect="project-management" />
        </x-ui.card>
    </div>
</x-layouts::app>
