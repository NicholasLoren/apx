<x-layouts::app :title="$page->title" :description="$page->summary">
    <x-apx.page-header :title="$page->title" :eyebrow="__('Company')"
        :lead="__('Uganda\'s minerals, markets and experts in one place, run from Kampala.')" />

    <div class="mx-auto grid max-w-[1240px] gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="apx-prose text-lg">{!! $page->html() !!}</div>
        <aside class="grid content-start gap-4">
            @foreach ([[__('Atlas'), __('Every mineral, by district, with prices'), route('atlas.index')], [__('Marketplace'), __('Ore, tailings, claims and equipment'), route('marketplace.index')], [__('Experts'), __('Checked professionals'), route('experts')], [__('Services'), __('Geology, compliance, projects'), route('services.index')], [__('Standards'), __('The standards and law we work to'), route('standards')], [__('Help Center'), __('How APXTRACT works, step by step'), route('help.index')]] as [$h, $t, $href])
                <a href="{{ $href }}" class="rounded border border-border bg-card p-4 text-foreground shadow-panel hover:border-link hover:no-underline">
                    <b class="block">{{ $h }}</b><span class="text-sm text-muted-foreground">{{ $t }}</span>
                </a>
            @endforeach
        </aside>
    </div>
</x-layouts::app>
