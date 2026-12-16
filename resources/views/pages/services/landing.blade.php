<x-layouts::app :title="$service['title']" :description="$service['text']">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="['Services' => route('services.index'), $service['title'] => null]" />
    </div>

    <x-apx.page-header :title="$service['title']" :lead="$service['text']" class="!pt-5 !pb-6" />

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            <x-ui.card title="What is included">
                <ul class="grid gap-2.5">
                    @foreach ($service['includes'] as $item)
                        <li class="flex gap-2.5"><x-ui.icon name="check" class="mt-1 text-up" /> {{ $item }}</li>
                    @endforeach
                </ul>
            </x-ui.card>

            <x-ui.card title="Pricing">
                <p class="text-muted-foreground">Every job is quoted after a short call: you get a written scope, the people involved and a fixed or staged price before any work starts.</p>
            </x-ui.card>

            <section aria-labelledby="others-h">
                <h2 id="others-h" class="mb-3 text-2xl font-extrabold">Other services</h2>
                <ul class="grid gap-3 sm:grid-cols-3">
                    @foreach ($others as $o)
                        <li><a href="{{ route('services.show', $o['slug']) }}" class="flex h-full items-center gap-3 rounded border border-border bg-card p-3.5 text-foreground shadow-panel hover:border-link hover:no-underline">
                            <x-ui.icon :name="$o['icon']" class="size-5 text-primary" /> <b>{{ $o['title'] }}</b>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        </div>

        <x-ui.card title="Book this service" class="lg:sticky lg:top-24">
            <livewire:consultations.request-form :source="'service:'.$service['service']" :preselect="$service['service']" />
        </x-ui.card>
    </div>
</x-layouts::app>
