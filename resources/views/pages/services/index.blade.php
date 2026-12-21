<x-layouts::app :title="__('Services: geology, governance, project management and experts')"
    :description="__('Exploration geology, reserve estimation, processing, traceability, compliance, ESG and financing for mineral projects in Uganda, with project management and expert sourcing.')">
    <x-apx.page-header :title="__('Services')" :eyebrow="__('Work with APXTRACT')"
        :lead="__('Book a single consultation, or hand us the whole project. Every engagement has one accountable coordinator in Kampala.')">
        <x-slot:actions><x-ui.button :href="route('book')" ping>{{ __('Book a consultation') }}</x-ui.button></x-slot:actions>
    </x-apx.page-header>

    @if (count($categories) > 1)
        <nav aria-label="{{ __('Service categories') }}" class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-2">
            <ul class="flex flex-wrap gap-2">
                @foreach ($categories as $c)
                    <li><a href="#{{ $c['slug'] }}" class="inline-flex items-center gap-1.5 rounded border border-border bg-card px-3 py-1.5 text-sm font-semibold text-foreground hover:border-link hover:no-underline">
                        {{ $c['name'] }} <span class="font-normal text-muted-foreground">{{ $c['services']->count() }}</span>
                    </a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    @foreach ($categories as $c)
        <x-apx.section :id="$c['slug']" :title="$c['name']" class="scroll-mt-24 !pt-6">
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($c['services'] as $service)
                    <x-apx.service-card :service="$service" />
                @endforeach
            </div>
        </x-apx.section>
    @endforeach

    <x-apx.section :title="__('Delivery')" :intro="__('When you want us to run the work, or find the people for it.')" class="!pt-2">
        <ul class="grid gap-4 md:grid-cols-2">
            @foreach ($delivery as $s)
                <li class="relative flex gap-4 rounded border border-border bg-card p-[22px] shadow-panel transition-colors hover:border-link">
                    <span class="grid size-12 flex-none place-items-center rounded border border-border bg-card-head text-primary"><x-ui.icon :name="$s['icon']" class="size-6" /></span>
                    <div>
                        <h3 class="text-xl font-bold [font-stretch:100%] tracking-normal"><a href="{{ route('services.show', $s['slug']) }}" class="text-foreground after:absolute after:inset-0">{{ $s['title'] }}</a></h3>
                        <p class="mt-1.5 text-muted-foreground">{{ $s['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-apx.section>

    <x-apx.section :title="__('How it works')">
        <ol class="grid gap-4 md:grid-cols-3">
            @foreach ([[__('Tell us the brief'), 'Use the form or call us. A coordinator replies within one working day.'], [__('Agree scope and price'), 'We send a written scope, the people involved and a fixed or staged price.'], [__('Delivery and report'), 'Work is tracked in your dashboard; reports and data are delivered there.']] as $i => [$h, $t])
                <li class="rounded border border-border bg-card p-[18px] shadow-panel">
                    <span class="font-mono text-sm text-muted-foreground">0{{ $i + 1 }}</span>
                    <h3 class="mt-1 text-lg font-bold [font-stretch:100%] tracking-normal">{{ $h }}</h3>
                    <p class="mt-1 text-muted-foreground">{{ $t }}</p>
                </li>
            @endforeach
        </ol>
    </x-apx.section>
</x-layouts::app>
