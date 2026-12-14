{{--
    APX · Legal page: draft banner, last-updated date, and readable long-form text.
    Notices are drafts until legal review (T-31); `draft` shows that on the page.
--}}
@props(['title', 'description', 'updated', 'draft' => true])

<x-layouts::app :title="$title" :description="$description">
    <x-apx.page-header :title="$title" eyebrow="Legal" :lead="'Last updated '.$updated.'.'" />

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-14">
        @if ($draft)
            <x-ui.alert variant="warning" title="Draft for legal review" class="mb-6 max-w-[72ch]">
                This notice describes how the platform works today. It is being reviewed by counsel and may change before launch.
            </x-ui.alert>
        @endif
        <div class="max-w-[72ch] text-[17px] leading-relaxed [&_a]:underline [&_a]:underline-offset-2 [&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:text-2xl [&_h2]:font-extrabold [&_h3]:mt-6 [&_h3]:mb-2 [&_h3]:text-lg [&_h3]:font-bold [&_li]:mt-1.5 [&_p]:mt-3 [&_table]:mt-4 [&_table]:w-full [&_table]:text-[15px] [&_td]:border-b [&_td]:border-border-soft [&_td]:py-2 [&_td]:pr-4 [&_td]:align-top [&_th]:border-b-2 [&_th]:border-border [&_th]:py-2 [&_th]:pr-4 [&_th]:text-left [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-6">
            {{ $slot }}
        </div>
    </div>
</x-layouts::app>
