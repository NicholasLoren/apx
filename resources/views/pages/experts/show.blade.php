@php
    $p = $profile;
    $sections = array_filter([
        'Qualifications' => $p->qualifications,
        'Certifications and licences' => $p->certifications,
        'Professional memberships' => $p->memberships,
        'Previous projects' => $p->projects,
        'Contribution to mining communities and professional achievements' => $p->contribution,
    ], fn ($v) => filled($v));
@endphp

<x-layouts::app :title="$p->name.($p->title ? ', '.$p->title : '')" :description="$p->headline ?: $p->name.' on '.config('app.name')" :noindex="$preview">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="$p->isSupplier() ? ['Equipment suppliers' => route('suppliers'), $p->name => null] : ['Experts' => route('experts'), $p->name => null]" />
    </div>

    @if ($preview)
        <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-4">
            <x-ui.alert variant="info">{{ __('Preview. This profile is :value and not public.', ['value' => strtolower($p->status->label())]) }} <a href="{{ route('dashboard.profile', ['kind' => $p->kind]) }}">{{ __('Back to the profile') }}</a></x-ui.alert>
        </div>
    @endif
    @if (session('status'))
        <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-4"><x-ui.alert variant="success">{{ session('status') }}</x-ui.alert></div>
    @endif

    <header class="mx-auto flex max-w-[1240px] flex-wrap items-start gap-5 px-[max(16px,3vw)] pt-6 pb-6">
        <x-ui.avatar :name="$p->name" :src="$p->photoUrl()" :label="$p->isCompany() ? $p->name.' logo' : __('Photo of ').$p->name" @class(['size-24 text-3xl', 'rounded' => $p->isCompany()]) />
        <div class="min-w-0 flex-1 basis-80">
            <p class="text-sm font-semibold text-muted-foreground">{{ $p->isCompany() ? __('Company') : __('Professional') }}</p>
            <h1 class="text-3xl font-extrabold sm:text-4xl">{{ $p->name }}</h1>
            @if ($p->title) <p class="mt-1 text-lg text-muted-foreground">{{ $p->title }}</p> @endif
            @if ($p->headline) <p class="mt-2 max-w-3xl text-lg">{{ $p->headline }}</p> @endif
            <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[15px] text-muted-foreground">
                <x-ui.badge :variant="match ($p->availability) { 'available' => 'success', 'limited' => 'claim', default => 'outline' }">{{ $p->availabilityLabel() }}</x-ui.badge>
                @if ($exp = $p->experienceLabel()) <span>{{ $exp }}</span> @endif
                @if ($p->languages) <span>{{ implode(', ', $p->languageNames()) }}</span> @endif
                @if ($level = App\Support\Identity\Levels::label($p->owner)) <span class="inline-flex items-center gap-1 font-semibold text-up"><x-ui.icon name="badge-check" class="size-4" /> {{ $level }}</span> @endif
                @if ($p->published_at) <span>{{ __('Reviewed by :value', ['value' => config('app.name')]) }}</span> @endif
            </p>
        </div>
    </header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="grid gap-6">
            @if ($p->bio)
                <x-ui.card :title="__('About')"><div class="whitespace-pre-line text-[17px] leading-relaxed">{{ $p->bio }}</div></x-ui.card>
            @endif

            <x-ui.card :title="__('Work')">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-[180px_1fr]">
                    @if ($p->disciplines)
                        <dt class="text-muted-foreground">{{ __('Disciplines') }}</dt>
                        <dd class="flex flex-wrap gap-1.5">@foreach ($p->disciplineNames() as $d) <x-ui.badge variant="outline">{{ $d }}</x-ui.badge> @endforeach</dd>
                    @endif
                    @if ($p->minerals->isNotEmpty())
                        <dt class="text-muted-foreground">{{ __('Commodities') }}</dt>
                        <dd>@foreach ($p->minerals as $m)<a href="{{ route('atlas.show', $m->slug) }}">{{ $m->name }}</a>@if (! $loop->last), @endif @endforeach</dd>
                    @endif
                    @if ($p->districts->isNotEmpty())
                        <dt class="text-muted-foreground">{{ __('Districts') }}</dt>
                        <dd>@foreach ($p->districts as $d)<a href="{{ route('districts.show', $d->slug) }}">{{ $d->name }}</a>@if (! $loop->last), @endif @endforeach</dd>
                    @endif
                    @if ($p->fees)
                        <dt class="text-muted-foreground">{{ __('Fees') }}</dt><dd>{{ $p->fees }}</dd>
                    @endif
                </dl>
            </x-ui.card>

            @if ($products->isNotEmpty())
                <x-ui.card :title="__('Products')" flush>
                    <ul>
                        @foreach ($products as $l)
                            <li class="border-b border-border-soft last:border-0">
                                <a href="{{ route('marketplace.show', $l->slug) }}" class="flex flex-wrap items-baseline gap-x-3 px-[15px] py-3 text-foreground hover:bg-card-head hover:no-underline">
                                    <b class="min-w-0 flex-1">{{ $l->title }}</b>
                                    @if ($l->district) <span class="text-sm text-muted-foreground">{{ $l->district->name }}</span> @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            @if ($p->services->isNotEmpty())
                <x-ui.card :title="__('Services')" flush>
                    <ul>
                        @foreach ($p->services as $s)
                            <li class="border-b border-border-soft last:border-0">
                                <a href="{{ $s->url() }}" class="flex flex-wrap items-baseline gap-x-3 px-[15px] py-3 text-foreground hover:bg-card-head hover:no-underline">
                                    <b class="min-w-0 flex-1">{{ $s->title }}</b>
                                    <span class="font-mono text-sm">{{ $s->priceLabel() }}</span>
                                    @if ($s->duration) <span class="text-sm text-muted-foreground">{{ $s->duration }}</span> @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            @foreach ($sections as $heading => $text)
                <x-ui.card :title="$heading"><div class="whitespace-pre-line">{{ $text }}</div></x-ui.card>
            @endforeach

            @if ($p->isCompany() && $p->members->isNotEmpty())
                <section aria-labelledby="people-h">
                    <h2 id="people-h" class="mb-3 text-xl font-bold">{{ __('People') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($p->members as $m) <x-apx.expert-card :profile="$m" /> @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="grid gap-4">
            @if (! $preview)
                <x-ui.card :title="$p->takesWork() ? __('Contact or hire') : __('Contact')" id="contact">
                    <livewire:experts.contact :profile="$p" :intent="request('intent', 'enquiry')" />
                </x-ui.card>
            @endif

            @if ($p->workFiles()->isNotEmpty() || $p->links || $p->website)
                <x-ui.card :title="__('Representative work')">
                    <ul class="grid gap-2 text-[15px]">
                        @foreach ($p->workFiles() as $file)
                            <li><a href="{{ $file->getUrl() }}" class="flex items-center gap-2" target="_blank" rel="noopener"><x-ui.icon name="file-text" /> {{ $file->name }} <span class="text-sm text-muted-foreground">{{ __('PDF, :human_readable_size', ['human_readable_size' => $file->human_readable_size]) }}</span></a></li>
                        @endforeach
                        @foreach ($p->links ?? [] as $link)
                            <li><a href="{{ $link }}" class="flex items-center gap-2 break-all" target="_blank" rel="noopener nofollow ugc"><x-ui.icon name="external-link" /> {{ Str::limit(preg_replace('#^https?://(www\.)?#', '', $link), 60) }}</a></li>
                        @endforeach
                        @if ($p->website)
                            <li><a href="{{ $p->website }}" class="flex items-center gap-2 break-all" target="_blank" rel="noopener nofollow ugc"><x-ui.icon name="globe" /> {{ preg_replace('#^https?://(www\.)?#', '', $p->website) }}</a></li>
                        @endif
                    </ul>
                </x-ui.card>
            @endif

            @if ($p->companies->isNotEmpty())
                <x-ui.card :title="__('Works with')">
                    <ul class="grid gap-2">
                        @foreach ($p->companies as $c)
                            <li class="flex items-center gap-2"><x-ui.avatar :name="$c->name" :src="$c->photoUrl()" class="size-8 rounded text-xs" />
                                <a href="{{ route('experts.show', $c) }}" class="font-semibold">{{ $c->name }}</a>@if ($c->pivot->role) <span class="text-sm text-muted-foreground">{{ $c->pivot->role }}</span> @endif</li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <x-apx.sample-notice>
                {{ __('Profiles are written by the professionals and companies themselves and reviewed by our team before they show here. Identity checks (KYC) come later. Agree scope and fees directly; you can also') }} <a href="{{ route('book', ['service' => 'expert-sourcing']) }}">{{ __('ask us to run the search') }}</a>.
            </x-apx.sample-notice>
        </aside>
    </div>
</x-layouts::app>
