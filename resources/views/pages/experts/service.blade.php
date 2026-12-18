@php $p = $profile; $s = $service; @endphp
<x-layouts::app :title="$s->title.' by '.$p->name" :description="Str::limit($s->scope, 155)" :noindex="$preview">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <nav aria-label="Breadcrumb" class="text-sm">
            <a href="{{ route('experts') }}">Experts</a> <x-ui.icon name="chevron-right" class="inline size-3.5 text-muted-foreground" />
            <a href="{{ route('experts.show', $p) }}">{{ $p->name }}</a> <x-ui.icon name="chevron-right" class="inline size-3.5 text-muted-foreground" />
            <span aria-current="page">{{ $s->title }}</span>
        </nav>
        @if ($preview) <x-ui.alert variant="warning" class="mt-4">Preview: this service is {{ strtolower($s->statusLabel()) }} and not public.</x-ui.alert> @endif
        <header class="mt-4 mb-6">
            <p class="text-sm font-semibold text-muted-foreground">Delivered by {{ $p->name }}@if ($p->owner?->identity_verified_at) · <span class="text-up">identity verified</span>@endif</p>
            <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $s->title }}</h1>
            <p class="mt-2 flex flex-wrap gap-x-4 text-[15px] text-muted-foreground">
                <span class="font-mono text-base font-semibold text-foreground">{{ $s->priceLabel() }}</span>
                @if ($s->duration) <span>{{ $s->duration }}</span> @endif
                @if ($s->service) <a href="{{ route('services.show', $s->service->slug) }}">{{ $s->service->title }}</a> @endif
            </p>
        </header>
    </div>
    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="grid gap-6">
            <x-ui.card title="Scope"><div class="whitespace-pre-line">{{ $s->scope }}</div></x-ui.card>
            <x-ui.card title="What you receive"><div class="whitespace-pre-line">{{ $s->deliverables }}</div></x-ui.card>
            @if ($s->information_needed) <x-ui.card title="What they need from you"><div class="whitespace-pre-line">{{ $s->information_needed }}</div></x-ui.card> @endif
        </div>
        <aside class="grid gap-4">
            <x-ui.card title="Order this service">
                <p class="text-[15px]">Describe your site and what you need. {{ $p->name }} accepts with a date{{ $s->price_minor === null ? ' and a price' : '' }}, and the order tracks the work to delivery and your approval.</p>
                @if (! $preview)
                    <x-ui.button class="mt-3" :href="route('dashboard.service-orders.create', ['service' => $s->id])"><x-ui.icon name="briefcase" /> Order</x-ui.button>
                @endif
            </x-ui.card>
            <x-apx.sample-notice>Provider services are offered by the professional or company named, and reviewed by our team before they are listed.</x-apx.sample-notice>
        </aside>
    </div>
</x-layouts::app>
