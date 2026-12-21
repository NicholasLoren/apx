{{--
    APX · An expert or company in the directory (FR-52): photo or logo, name,
    title, where they work, disciplines, experience and availability.
    <x-apx.expert-card :profile="$profile" />
--}}
@props(['profile'])

@php $p = $profile; @endphp

<article {{ $attributes->class('relative flex flex-col rounded border border-border bg-card p-[18px] shadow-panel transition-shadow hover:shadow-[0_4px_14px_rgb(0_0_0/0.08)]') }}>
    <div class="flex items-start gap-3">
        <x-ui.avatar :name="$p->name" :src="$p->photoUrl()" @class(['size-14 text-lg', 'rounded' => $p->isCompany()]) />
        <div class="min-w-0">
            <h2 class="text-lg font-bold leading-snug [font-stretch:100%] tracking-normal">
                <a href="{{ route('experts.show', $p) }}" class="text-foreground after:absolute after:inset-0 hover:no-underline">{{ $p->name }}</a>
            </h2>
            <p class="text-[15px] text-muted-foreground">{{ $p->title ?: __(\App\Models\Profile::KINDS[$p->kind]) }}</p>
            @if ($level = App\Support\Identity\Levels::label($p->owner)) <p class="mt-0.5 inline-flex items-center gap-1 text-[13px] font-semibold text-up"><x-ui.icon name="badge-check" class="size-3.5" /> {{ $level }}</p> @endif
        </div>
    </div>
    @if ($p->headline) <p class="mt-3 line-clamp-2 text-[15px]">{{ $p->headline }}</p> @endif
    <p class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted-foreground">
        @if ($place = $p->placeLabel()) <span><x-ui.icon name="map-pin" class="inline size-3.5" /> {{ $place }}</span> @endif
        @if ($p->years_experience !== null) <span>{{ $p->experienceLabel() }}</span> @endif
    </p>
    @if ($skills = array_slice($p->disciplineNames(), 0, 3))
        <ul class="mt-3 flex flex-wrap gap-1.5">
            @foreach ($skills as $skill) <li><x-ui.badge variant="outline">{{ $skill }}</x-ui.badge></li> @endforeach
        </ul>
    @endif
    <div class="mt-auto flex items-center justify-between gap-2 pt-4">
        <x-ui.badge :variant="match ($p->availability) { 'available' => 'success', 'limited' => 'claim', default => 'outline' }">{{ $p->availabilityLabel() }}</x-ui.badge>
        @if ($p->isCompany()) <x-ui.badge variant="outline"><x-ui.icon name="building-2" /> {{ __('Company') }}</x-ui.badge> @endif
    </div>
</article>
