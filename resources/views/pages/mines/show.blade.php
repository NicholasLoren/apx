@php
    $coords = $mine->publicCoordinates();
    $points = $coords ? [['name' => $mine->name, 'slug' => $mine->slug, 'lat' => $coords[0], 'lng' => $coords[1], 'url' => route('mines.show', $mine), 'minerals' => [], 'selected' => true]] : [];
@endphp
<x-layouts::app :title="$mine->name" :description="Str::limit($mine->name.': '.$mine->minerals->pluck('name')->join(', ').' mine in '.$mine->district?->name.'.', 160)">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] py-8">
        <x-apx.breadcrumbs :items="['Mines register' => route('mines.index'), $mine->name => null]" />
        <div class="mt-4 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="grid gap-6">
                <div>
                    <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $mine->name }}</h1>
                    <p class="mt-2 text-muted-foreground">{{ collect([$mine->locality, $mine->district?->name])->filter()->join(', ') }}</p>
                </div>
                @if ($mine->summary)
                    <x-ui.card title="About the mine"><p class="whitespace-pre-line">{{ $mine->summary }}</p></x-ui.card>
                @endif
                @if ($coords)
                    <x-apx.district-map :points="$points" :label="'Map showing the location of '.$mine->name" />
                @endif
                @if ($listings->isNotEmpty())
                    <section>
                        <h2 class="mb-3 text-xl font-bold">Listings from this mine</h2>
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($listings as $l) <x-apx.listing-card :listing="$l->card()" /> @endforeach
                        </div>
                    </section>
                @endif
            </div>
            <aside class="grid gap-6">
                <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 rounded border border-border bg-card p-[15px] text-[15px] shadow-panel">
                    <dt class="text-muted-foreground">Minerals</dt>
                    <dd>@foreach ($mine->minerals as $m)<a href="{{ route('atlas.show', $m->slug) }}">{{ $m->name }}</a>@if (! $loop->last), @endif @endforeach</dd>
                    <dt class="text-muted-foreground">District</dt>
                    <dd>@if ($mine->district)<a href="{{ route('districts.show', $mine->district->slug) }}">{{ $mine->district->name }}</a>@endif</dd>
                    @if ($mine->publicOperator()) <dt class="text-muted-foreground">Operator</dt><dd>{{ $mine->publicOperator() }}</dd> @endif
                    <dt class="text-muted-foreground">Location</dt>
                    <dd>{{ $coords ? number_format($coords[0], 4).', '.number_format($coords[1], 4) : 'District only, at the owner\'s request' }}</dd>
                    <dt class="text-muted-foreground">Listed</dt><dd>with the owner's consent, {{ $mine->published_at->apxDate() }}</dd>
                </dl>
                <x-ui.card title="Interested in this mine?">
                    <p class="text-sm text-muted-foreground">Our team can put you in touch with the owner, or arrange a site visit and checks.</p>
                    <x-ui.button :href="route('book')" variant="default" class="mt-3">Talk to us</x-ui.button>
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-layouts::app>
