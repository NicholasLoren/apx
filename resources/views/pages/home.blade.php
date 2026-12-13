<x-layouts::app>
    <section class="relative overflow-hidden bg-ink text-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.2fr_1fr] lg:items-center">
            <div>
                <p class="mb-4 text-sm font-semibold uppercase tracking-wider text-copper">Uganda's minerals platform</p>
                <h1 class="text-4xl font-bold leading-[1.05] sm:text-5xl lg:text-6xl">Every mineral, market and expert. In one place.</h1>
                <p class="mt-6 max-w-xl text-lg text-white/75">
                    A mineral atlas with live prices, a moderated marketplace for mines, ore and equipment,
                    and vetted geology and governance professionals.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button href="{{ route('register') }}" size="lg">Create a free account</x-ui.button>
                    <x-ui.button href="#pillars" size="lg" variant="outline" class="border-white/30 bg-transparent text-white hover:bg-white/10">See what's coming</x-ui.button>
                </div>
            </div>
            <div class="hidden lg:block" aria-hidden="true">
                <div class="relative mx-auto aspect-square max-w-sm">
                    <div class="absolute inset-8 rotate-45 rounded-3xl bg-gradient-to-br from-malachite to-ink shadow-2xl"></div>
                    <div class="absolute inset-20 rotate-12 rounded-2xl bg-gradient-to-br from-copper/90 to-copper/30"></div>
                </div>
            </div>
        </div>
    </section>

    <x-apx.section id="pillars" title="Built for everyone who works with Ugandan minerals" intro="The platform launches in phases. Each part below opens as it is ready.">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['gem', 'Mineral atlas', 'Profiles, districts, reserves and live prices for every mineral in Uganda\'s inventory.'],
                ['store', 'Marketplace', 'Moderated listings for mines, ore, tailings, equipment and claims.'],
                ['users', 'Expert network', 'Geologists, surveyors, lawyers and ESG specialists, verified by our team.'],
                ['clipboard-list', 'Services', 'Consultations, project management and expert sourcing, booked online.'],
            ] as [$icon, $title, $text])
                <x-ui.card class="h-full">
                    <div class="mb-4 inline-flex size-10 items-center justify-center rounded bg-primary-soft text-primary">
                        <x-ui.icon :name="$icon" class="size-5" />
                    </div>
                    <h3 class="font-semibold">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-muted-foreground">{{ $text }}</p>
                </x-ui.card>
            @endforeach
        </div>
    </x-apx.section>
</x-layouts::app>
