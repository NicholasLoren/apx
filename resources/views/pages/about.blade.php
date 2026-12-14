<x-layouts::app title="About APXTRACT"
    description="APXTRACT brings Uganda's mineral information, a moderated marketplace and checked professionals into one place, based in Kampala.">
    <x-apx.page-header title="About APXTRACT" eyebrow="Company"
        lead="Uganda's minerals, markets and experts in one place, run from Kampala." />

    <div class="mx-auto grid max-w-[1240px] gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="max-w-[68ch] space-y-4 text-lg">
            <p>Information about Uganda's minerals is scattered across old survey reports, ministry files and word of mouth. Buyers struggle to tell real material from rumour, and owners of ore, tailings and claims struggle to reach serious buyers.</p>
            <p>APXTRACT puts it in one place: an atlas of every commodity in the national inventory with cited figures, a marketplace where every listing is checked before it goes live, and a network of geologists, lawyers and specialists our team has vetted.</p>
            <p>We never invent numbers. Where the inventory says exploration is required, we say so; every resource figure carries its source.</p>
        </div>
        <aside class="grid content-start gap-4">
            @foreach ([['Atlas', 'Every mineral, by district, with prices', route('atlas.index')], ['Marketplace', 'Ore, tailings, claims and equipment', route('marketplace.index')], ['Experts', 'Checked professionals', route('experts')], ['Services', 'Geology, compliance, projects', route('services.index')]] as [$h, $t, $href])
                <a href="{{ $href }}" class="rounded border border-border bg-card p-4 text-foreground shadow-panel hover:border-link hover:no-underline">
                    <b class="block">{{ $h }}</b><span class="text-sm text-muted-foreground">{{ $t }}</span>
                </a>
            @endforeach
        </aside>
    </div>
</x-layouts::app>
