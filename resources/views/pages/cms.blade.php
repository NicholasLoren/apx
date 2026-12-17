{{-- A CMS site page (FR-122), e.g. /standards. --}}
<x-layouts::app :title="$page->title" :description="$page->summary">
    <x-apx.page-header :title="$page->title" :lead="$page->summary" />
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-14">
        <div class="apx-prose">{!! $page->html() !!}</div>
    </div>
</x-layouts::app>
