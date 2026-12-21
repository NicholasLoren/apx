@php $samples = \App\Support\HomeContent::expertsAreSamples(); $experts = $samples ? \App\Support\HomeContent::experts() : []; @endphp

<x-layouts::app :title="__('Mining experts in Uganda')"
    :description="__('Geologists, mining lawyers, ESG specialists and metallurgists in Uganda, checked by the APXTRACT team. Hire one directly or let us shortlist for you.')">
    <x-apx.page-header :title="__('Experts')" :eyebrow="__('Professional network')"
        :lead="__('Geologists, lawyers, ESG specialists, metallurgists and the firms they work for. Every profile is reviewed by our team before it shows here.')">
        <x-slot:actions>
            <x-ui.button :href="route('book', ['service' => 'expert-sourcing'])" ping>{{ __('Find me an expert') }}</x-ui.button>
            <x-ui.button :href="auth()->user()?->can('profiles.create') ? route('dashboard.profile') : (auth()->check() ? route('dashboard') : sign_up_url())" variant="default">
                {{ auth()->user()?->can('profiles.create') ? __('Your profile') : __('Join as a professional') }}
            </x-ui.button>
        </x-slot:actions>
    </x-apx.page-header>

    @if (session('status'))
        <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-4"><x-ui.alert variant="success">{{ session('status') }}</x-ui.alert></div>
    @endif

    @if (! $samples)
        <livewire:experts.browse />
    @else

    <div class="mx-auto max-w-[1240px] space-y-4 px-[max(16px,3vw)] pb-12">
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($experts as $i => $x)
                <li class="flex flex-col rounded border border-border bg-card p-[18px] shadow-panel">
                    <span class="grid size-14 place-items-center rounded-full text-lg font-bold text-fill-foreground {{ ['bg-ore', 'bg-claim', 'bg-ind', 'bg-muted-foreground'][$i % 4] }}" aria-hidden="true">
                        {{ collect(explode(' ', $x['name']))->map(fn ($w) => $w[0])->join('') }}
                    </span>
                    <h2 class="mt-3 text-lg font-bold [font-stretch:100%] tracking-normal">{{ $x['name'] }}</h2>
                    <p class="text-muted-foreground">{{ $x['role'] }}</p>
                    <p class="mt-1 flex items-center gap-1 text-sm text-muted-foreground"><x-ui.icon name="map-pin" class="size-3.5" /> {{ $x['place'] }}</p>
                    <ul class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($x['skills'] as $skill)
                            <li><x-ui.badge variant="outline">{{ $skill }}</x-ui.badge></li>
                        @endforeach
                    </ul>
                    <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                        <x-ui.badge variant="success"><x-ui.icon name="badge-check" /> {{ __('Verified') }}</x-ui.badge>
                        <a href="{{ route('book', ['service' => 'expert-sourcing']) }}" class="text-sm font-semibold">{{ __('Contact') }}</a>
                    </div>
                </li>
            @endforeach
        </ul>
        <x-apx.sample-notice>{{ __('Sample profiles until the first professional\'s profile is reviewed and published. Then this page lists real profiles, with filters by discipline, commodity and district, and direct contact.') }}</x-apx.sample-notice>
    </div>
    @endif
</x-layouts::app>
