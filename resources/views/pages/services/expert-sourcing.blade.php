{{-- FR-100: Solutions → Expert sourcing. APXTRACT sources, interviews and shortlists the people for the job. --}}
<x-layouts::app title="Expert sourcing: geologists, engineers and lawyers in Uganda"
    description="Describe the job; we recommend checked geologists, surveyors, metallurgists and lawyers, and you hire from a shortlist. Contract and payment through APXTRACT.">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="['Services' => route('services.index'), 'Expert sourcing' => null]" />
    </div>

    <x-apx.page-header title="Expert sourcing" eyebrow="Solutions"
        lead="Tell us who you need. We find, check and interview geologists, surveyors, metallurgists and lawyers, and you hire from a shortlist."
        class="!pt-5 !pb-6">
        <x-slot:actions>
            <x-ui.button href="#book" ping>Schedule a call</x-ui.button>
            <x-ui.button variant="default" :href="route('experts')">Browse experts</x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            <section aria-labelledby="steps-h">
                <h2 id="steps-h" class="mb-3 text-2xl font-extrabold">How it works</h2>
                <ol class="grid gap-4 md:grid-cols-3">
                    @foreach ($steps as $i => [$icon, $title, $text])
                        <li data-reveal class="rounded border border-border bg-card p-[18px] shadow-panel">
                            <div class="flex items-center gap-3">
                                <span class="font-mono text-sm text-muted-foreground">0{{ $i + 1 }}</span>
                                <x-ui.icon :name="$icon" class="size-5 text-primary" />
                            </div>
                            <h3 class="mt-2 text-lg font-bold [font-stretch:100%] tracking-normal">{{ $title }}</h3>
                            <p class="mt-1 text-muted-foreground">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section aria-labelledby="why-h">
                <h2 id="why-h" class="mb-3 text-2xl font-extrabold">Why source through APXTRACT</h2>
                <ul class="grid gap-4">
                    @foreach ($why as [$icon, $title, $text])
                        <li data-reveal class="flex gap-4 rounded border border-border bg-card p-[18px] shadow-panel">
                            <span class="grid size-11 flex-none place-items-center rounded border border-border bg-card-head text-primary"><x-ui.icon :name="$icon" class="size-5" /></span>
                            <div>
                                <h3 class="text-lg font-bold [font-stretch:100%] tracking-normal">{{ $title }}</h3>
                                <p class="mt-1 text-muted-foreground">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <x-ui.card title="Pricing">
                <p class="text-muted-foreground">Sourcing is quoted once the brief is agreed, before any work starts. The contract and payment for the person you hire run through APXTRACT.</p>
            </x-ui.card>

            <p class="text-muted-foreground">
                Rather hand over the whole programme? See <a href="{{ route('services.show', 'project-management') }}">project management</a>,
                or <a href="{{ route('services.index') }}">every service</a>.
            </p>
        </div>

        <x-ui.card id="book" title="Schedule a call" class="scroll-mt-24 lg:sticky lg:top-24">
            <livewire:consultations.request-form source="service:expert-sourcing" preselect="expert-sourcing" />
        </x-ui.card>
    </div>
</x-layouts::app>
