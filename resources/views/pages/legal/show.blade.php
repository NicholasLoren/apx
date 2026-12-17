{{-- A legal notice from Dashboard → Pages (FR-122). Under review shows the T-31 draft banner. --}}
<x-apx.legal :title="$page->title" :description="$page->summary" :updated="$page->published_at->apxDate()" :draft="$page->under_review">
    {!! $page->html() !!}
</x-apx.legal>
