{{--
    APX · Service card: an offering from the services catalogue (FR-10) with its
    icon, summary and first activities. The whole card links to the offering.

    <x-apx.service-card :service="$service" />
--}}
@props(['service', 'level' => 'h3'])

<article {{ $attributes->class('relative flex gap-4 rounded border border-border bg-card p-[22px] shadow-panel transition-colors hover:border-link') }}>
    <span class="grid size-12 flex-none place-items-center rounded border border-border bg-card-head text-primary">
        <x-ui.icon :name="$service->icon" class="size-6" />
    </span>
    <div class="min-w-0">
        <{{ $level }} class="text-xl font-bold [font-stretch:100%] tracking-normal">
            <a href="{{ route('services.show', $service->slug) }}" class="text-foreground after:absolute after:inset-0">{{ $service->title }}</a>
        </{{ $level }}>
        <p class="mt-1.5 text-muted-foreground">{{ $service->summary }}</p>
        @if ($service->activities->isNotEmpty())
            <ul class="mt-3 grid gap-1 text-sm">
                @foreach ($service->activities->take(3) as $activity)
                    <li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 flex-none text-up" /> {{ $activity->title }}</li>
                @endforeach
            </ul>
        @endif
        <span class="mt-3 inline-flex items-center gap-1 font-semibold text-link">{{ __('Details') }} <x-ui.icon name="arrow-right" /></span>
    </div>
</article>
