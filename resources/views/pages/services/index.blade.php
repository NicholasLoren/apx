<x-layouts::app title="Services: geology, licensing, project management and experts"
    description="Book a single consultation or hand us the whole project: exploration and geology, licensing and compliance, project management and expert sourcing in Uganda.">
    <x-apx.page-header title="Services" eyebrow="Work with APXTRACT"
        lead="Book a single consultation, or hand us the whole project. Every engagement has one accountable coordinator in Kampala.">
        <x-slot:actions><x-ui.button :href="route('book')" ping>Book a consultation</x-ui.button></x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] gap-4 px-[max(16px,3vw)] pb-8 md:grid-cols-2">
        @foreach ($services as $s)
            <article class="relative flex gap-4 rounded border border-border bg-card p-[22px] shadow-panel transition-colors hover:border-link">
                <span class="grid size-12 flex-none place-items-center rounded border border-border bg-card-head text-primary">
                    <x-ui.icon :name="$s['icon']" class="size-6" />
                </span>
                <div>
                    <h2 class="text-xl font-bold [font-stretch:100%] tracking-normal">
                        <a href="{{ route('services.show', $s['slug']) }}" class="text-foreground after:absolute after:inset-0">{{ $s['title'] }}</a>
                    </h2>
                    <p class="mt-1.5 text-muted-foreground">{{ $s['text'] }}</p>
                    <ul class="mt-3 grid gap-1 text-sm">
                        @foreach (array_slice($s['includes'], 0, 3) as $item)
                            <li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 text-up" /> {{ $item }}</li>
                        @endforeach
                    </ul>
                    <span class="mt-3 inline-flex items-center gap-1 font-semibold text-link">Details <x-ui.icon name="arrow-right" /></span>
                </div>
            </article>
        @endforeach
    </div>

    <x-apx.section title="How it works">
        <ol class="grid gap-4 md:grid-cols-3">
            @foreach ([['Tell us the brief', 'Use the form or call us. A coordinator replies within one working day.'], ['Agree scope and price', 'We send a written scope, the people involved and a fixed or staged price.'], ['Delivery and report', 'Work is tracked in your dashboard; reports and data are delivered there.']] as $i => [$h, $t])
                <li class="rounded border border-border bg-card p-[18px] shadow-panel">
                    <span class="font-mono text-sm text-muted-foreground">0{{ $i + 1 }}</span>
                    <h3 class="mt-1 text-lg font-bold [font-stretch:100%] tracking-normal">{{ $h }}</h3>
                    <p class="mt-1 text-muted-foreground">{{ $t }}</p>
                </li>
            @endforeach
        </ol>
    </x-apx.section>
</x-layouts::app>
