<x-layouts::app :title="$name" :description="$lead">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
        <x-apx.breadcrumbs :items="[__('Services') => route('services.index'), $name => null]" />
    </div>

    <x-apx.page-header :title="$name" :lead="$lead" class="!pt-5 !pb-6">
        <x-slot:actions><x-ui.button :href="route('book')" ping>{{ __('Book a consultation') }}</x-ui.button></x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] gap-4 px-[max(16px,3vw)] pb-8 md:grid-cols-2">
        @forelse ($services as $service)
            <x-apx.service-card :service="$service" level="h2" />
        @empty
            <x-ui.empty icon="briefcase" :title="__('No services listed yet')" class="md:col-span-2">{{ __('Ask us anyway:') }} <a href="{{ route('book') }}">{{ __('book a consultation') }}</a>.</x-ui.empty>
        @endforelse
    </div>

    @foreach (array_map(fn ($f) => array_map('__', $f), App\Models\Service::FAMILIES) as $key => [$other])
        @continue($key === $family)
        <p class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12 text-muted-foreground">
            {{ __('Looking for something else? See') }} <a href="{{ route('services.family', $key) }}">{{ Str::lower($other) }}</a>{{ __(', or') }} <a href="{{ route('services.index') }}">{{ __('every service') }}</a>.
        </p>
    @endforeach
</x-layouts::app>
