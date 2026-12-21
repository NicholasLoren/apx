<x-layouts::app :title="$service->title" :description="$service->summary">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Services') => route('services.index'), $service->familyName() => route('services.family', $service->family), $service->title => null]" />
    </div>

    <x-apx.page-header :title="$service->title" :eyebrow="$service->categoryName() ?? $service->familyName()" :lead="$service->summary" class="!pt-5 !pb-6" />

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="grid gap-6">
            @if ($service->paragraphs())
                <x-ui.card :title="__('About this service')">
                    <div class="grid max-w-[68ch] gap-3">
                        @foreach ($service->paragraphs() as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            @if ($service->activities->isNotEmpty())
                <x-ui.card :title="__('What we do')">
                    <ul class="grid gap-2.5 sm:grid-cols-2">
                        @foreach ($service->activities as $activity)
                            <li class="flex gap-2.5"><x-ui.icon name="check" class="mt-1 size-4 flex-none text-up" /> {{ $activity->title }}</li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <section aria-labelledby="packages-h" class="grid gap-3">
                <h2 id="packages-h" class="text-2xl font-extrabold">{{ $service->packages->isNotEmpty() ? __('Packages') : __('Pricing') }}</h2>
                @if ($service->packages->isNotEmpty())
                    <ul class="grid gap-4 sm:grid-cols-2">
                        @foreach ($service->packages as $package)
                            <li class="flex flex-col rounded border border-border bg-card p-[18px] shadow-panel">
                                <h3 class="text-lg font-bold [font-stretch:100%] tracking-normal">{{ $package->title }}</h3>
                                <p class="mt-1 flex flex-wrap items-baseline gap-x-3 text-sm text-muted-foreground">
                                    <span class="font-mono text-base font-semibold text-foreground">{{ $package->priceLabel() }}</span>
                                    @if ($package->duration) <span class="inline-flex items-center gap-1"><x-ui.icon name="clock" class="size-3.5" /> {{ $package->duration }}</span> @endif
                                </p>
                                <ul class="mt-3 mb-4 grid gap-1.5 text-[15px]">
                                    @foreach ($package->scope as $item)
                                        <li class="flex gap-2"><x-ui.icon name="check" class="mt-1 size-4 flex-none text-up" /> {{ $item }}</li>
                                    @endforeach
                                </ul>
                                <div class="mt-auto flex flex-wrap gap-2">
                                <x-ui.button size="sm" :href="route('dashboard.service-orders.create', ['package' => $package->id])">{{ __('Order this package') }}</x-ui.button>
                                <x-ui.button variant="default" size="sm" class="w-fit"
                                             x-data x-on:click="Livewire.dispatch('choose-package', { name: {{ Js::from($package->title) }} }); document.getElementById('book')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); setTimeout(() => document.getElementById('c-name')?.focus({ preventScroll: true }), 400)">
                                    {{ __('Ask about this package') }}
                                </x-ui.button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="flex items-center gap-2 text-[15px] font-semibold"><x-ui.icon name="badge-check" class="size-4 text-up" /> {{ __('Delivered by :value', ['value' => config('app.name')]) }}</p>
                <p class="text-muted-foreground">
                    {{ __(':value a written scope, the people involved and a fixed or staged price before any work starts.', ['value' => $service->packages->isNotEmpty() ? __('Need something different? Describe it in the form and we send a custom offer:') : 'Every job is quoted after a short call:']) }}
                </p>
            </section>

            @if ($providers->isNotEmpty())
                <section aria-labelledby="providers-h" class="grid gap-3">
                    <h2 id="providers-h" class="text-2xl font-extrabold">{{ __('Also offered by providers') }}</h2>
                    <p class="text-muted-foreground">{{ __('Professionals and companies on :value who deliver this work themselves. Each offer is reviewed by our team.', ['value' => config('app.name')]) }}</p>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        @foreach ($providers as $ps)
                            <li class="rounded border border-border bg-card p-[15px] shadow-panel">
                                <a href="{{ $ps->url() }}" class="font-bold">{{ $ps->title }}</a>
                                <p class="text-sm text-muted-foreground">{{ $ps->profile->name }}@if ($ps->profile->owner?->identity_verified_at) {{ __('· identity verified') }} @endif</p>
                                <p class="mt-1 font-mono text-sm">{{ $ps->priceLabel() }}@if ($ps->duration) <span class="font-sans text-muted-foreground">· {{ $ps->duration }}</span>@endif</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($service->minerals->isNotEmpty() || $service->standards)
                <div class="grid gap-6 sm:grid-cols-2">
                    @if ($service->minerals->isNotEmpty())
                        <x-ui.card :title="__('Related minerals')">
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($service->minerals as $mineral)
                                    <li><a href="{{ route('atlas.show', $mineral->slug) }}" class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center rounded border border-border bg-card-head px-3 text-[15px] text-foreground hover:border-link hover:no-underline">{{ $mineral->name }}</a></li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endif
                    @if ($service->standards)
                        <x-ui.card :title="__('Standards we work to')">
                            <ul class="grid gap-2 text-[15px]">
                                @foreach ($service->standards as $standard)
                                    <li class="flex gap-2"><x-ui.icon name="shield-check" class="mt-1 size-4 flex-none text-primary" /> {{ $standard }}</li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endif
                </div>
            @endif

            @if ($others->isNotEmpty())
                <section aria-labelledby="others-h">
                    <h2 id="others-h" class="mb-3 text-2xl font-extrabold">{{ __('More :value', ['value' => Str::lower($service->familyName())]) }}</h2>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        @foreach ($others as $o)
                            <li><a href="{{ route('services.show', $o->slug) }}" class="flex h-full items-center gap-3 rounded border border-border bg-card p-3.5 text-foreground shadow-panel hover:border-link hover:no-underline">
                                <x-ui.icon :name="$o->icon" class="size-5 flex-none text-primary" /> <b>{{ $o->title }}</b>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <x-ui.card id="book" :title="__('Book this service')" class="scroll-mt-24 lg:sticky lg:top-24">
            <livewire:consultations.request-form :source="'service:'.$service->slug" :preselect="$service->consultation_service" />
        </x-ui.card>
    </div>
</x-layouts::app>
