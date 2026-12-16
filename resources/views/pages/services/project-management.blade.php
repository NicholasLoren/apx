{{-- FR-90: Solutions → Project management. A dedicated project manager as an extension of the client's team. --}}
<x-layouts::app title="Project management for mineral projects in Uganda"
    description="One accountable project manager for your exploration or mining programme in Uganda: industry expertise, time and cost saved, a plan built around you, and full transparency.">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="['Services' => route('services.index'), 'Project management' => null]" />
    </div>

    <x-apx.page-header title="Project management" eyebrow="Solutions"
        lead="A dedicated project manager who works as part of your team: one person accountable for budget, contractors, permits and reporting, from first visit to final report."
        class="!pt-5 !pb-6">
        <x-slot:actions>
            <x-ui.button href="#book" ping>Book a consultation</x-ui.button>
            <x-ui.button variant="default" :href="route('services.index')">See all services</x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            <section aria-labelledby="benefits-h">
                <h2 id="benefits-h" class="mb-3 text-2xl font-extrabold">Why work with an APXTRACT project manager</h2>
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach ($benefits as [$icon, $title, $text])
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

            <x-ui.card title="What your project manager does">
                <ul class="grid gap-2.5 sm:grid-cols-2">
                    @foreach ($includes as $item)
                        <li class="flex gap-2.5"><x-ui.icon name="check" class="mt-1 flex-none text-up" /> {{ $item }}</li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Pricing">
                <p class="text-muted-foreground">Quoted after a short call: you get a written scope, the people involved and a fixed or staged price before any work starts.</p>
            </x-ui.card>

            <p class="text-muted-foreground">
                Need one piece of work rather than a whole programme? See our <a href="{{ route('services.family', 'core') }}">core services</a>
                and <a href="{{ route('services.family', 'governance') }}">corporate and governance services</a>, or let us <a href="{{ route('services.show', 'expert-sourcing') }}">find an expert</a> for you.
            </p>
        </div>

        <x-ui.card id="book" title="Book a consultation" class="scroll-mt-24 lg:sticky lg:top-24">
            <livewire:consultations.request-form source="service:project-management" preselect="project-management" />
        </x-ui.card>
    </div>
</x-layouts::app>
