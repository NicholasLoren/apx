{{--
    APX · Specimen viewer: real photo by default, 3D on request.
    three.js is a separate chunk fetched only when "3D" is pressed.
--}}
@props(['image', 'name', 'district', 'facts' => [], 'href' => '#', 'price' => null, 'change' => null])

@php $photo = \App\Support\HomeContent::photos()[$image]; @endphp

<figure {{ $attributes->class('m-0 rounded border border-border bg-card shadow-panel') }} x-data="specimenViewer" aria-labelledby="specimen-{{ $image }}">
    <div class="flex flex-wrap items-center gap-3 rounded-t border-b border-border bg-card-head px-[15px] py-2.5">
        <h2 id="specimen-{{ $image }}" class="text-base font-bold [font-stretch:100%] tracking-normal">{{ $name }}</h2>
        <x-ui.badge variant="outline">{{ $district }}</x-ui.badge>
        <span class="flex-1"></span>
        <div class="inline-flex overflow-hidden rounded border border-border bg-card" role="group" aria-label="{{ __('Specimen view') }}">
            <button type="button" @click="showPhoto()" :aria-pressed="(mode === 'photo').toString()" aria-pressed="true"
                    class="h-[34px] px-3.5 text-sm font-semibold aria-pressed:bg-foreground aria-pressed:text-card">{{ __('Photo') }}</button>
            <button type="button" @click="show3d()" :aria-pressed="(mode === '3d').toString()" aria-pressed="false"
                    class="h-[34px] border-l border-border px-3.5 text-sm font-semibold aria-pressed:bg-foreground aria-pressed:text-card">3D</button>
        </div>
    </div>

    <div class="group relative aspect-[4/3.4] overflow-hidden bg-stage" x-ref="stage">
        <img src="{{ asset('images/specimens/'.$image.'.webp') }}" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}"
             alt="{{ __(':name specimen photograph', ['name' => $name]) }}" fetchpriority="high" decoding="async"
             x-show="mode === 'photo'"
             class="size-full object-contain transition-transform duration-[1200ms] ease-out-expo group-hover:scale-[1.04]">
        <span class="absolute left-3 top-3 text-xs text-zinc-400" x-text="mode === '3d' ? '3D model drawn in code. Drag to turn, scroll to zoom.' : 'Photo: {{ e($photo['author']) }}, {{ $photo['license'] }}'">
            {{ __('Photo: :value, :value2', ['value' => $photo['author'], 'value2' => $photo['license']]) }}
        </span>
        <div x-show="state === 'loading'" x-cloak class="absolute inset-x-3 bottom-3 flex items-center gap-2.5 text-[13px] text-zinc-200">
            <span class="size-4 animate-spin rounded-full border-2 border-zinc-600 border-t-primary"></span>
            {{ __('Loading the 3D viewer…') }}
        </div>
        <p x-show="state === 'failed'" x-cloak class="absolute inset-x-3 bottom-3 text-[13px] text-zinc-200">{{ __('The 3D viewer could not load, so the photo is shown.') }}</p>
    </div>

    @if ($facts)
        <dl class="m-0 grid grid-cols-2 sm:grid-cols-4">
            @foreach ($facts as $label => $value)
                <div class="border-border-soft px-[15px] py-2.5 not-last:border-r max-sm:nth-[2]:border-r-0 max-sm:nth-[-n+2]:border-b">
                    <dt class="text-xs text-muted-foreground">{{ $label }}</dt>
                    <dd class="m-0 font-mono font-semibold">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-b border-t border-border bg-card-head px-[15px] py-2.5 text-[15px]">
        <a href="{{ $href }}">{{ __('Open the :value profile', ['value' => strtolower(\Illuminate\Support\Str::before($name, ' ('))]) }}</a>
        @if ($price)
            <span class="font-mono">{{ $price }} <x-apx.change :value="$change" /></span>
        @endif
    </div>
</figure>
