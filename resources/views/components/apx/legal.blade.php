{{--
    APX · Legal page: draft banner, last-updated date, and readable long-form text.
    Notices are drafts until legal review (T-31); `draft` shows that on the page.
--}}
@props(['title', 'description', 'updated', 'draft' => true])

<x-layouts::app :title="$title" :description="$description">
    <x-apx.page-header :title="$title" :eyebrow="__('Legal')" :lead="__('Last updated ').$updated.'.'" />

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-14">
        @if ($draft)
            <x-ui.alert variant="warning" :title="__('Draft for legal review')" class="mb-6 max-w-[72ch]">
                {{ __('This notice describes how the platform works today. It is being reviewed by counsel and may change before launch.') }}
            </x-ui.alert>
        @endif
        <div class="apx-prose">
            {{ $slot }}
        </div>
    </div>
</x-layouts::app>
