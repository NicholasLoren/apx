{{--
    APX UI · 3D model viewer for an uploaded .glb. Shows a poster until someone presses
    "View in 3D"; only then are three.js and the model downloaded. Drag to turn, scroll or
    pinch to zoom. Turning stops for people who prefer reduced motion.
    <x-ui.model-viewer :src="$model->getUrl()" label="Amethyst crystal" :size="$model->human_readable_size" :poster="$cover?->getUrl('card')" />
--}}
@props(['src', 'label', 'size' => null, 'poster' => null])

<div {{ $attributes->class('relative aspect-[4/3] overflow-hidden rounded bg-stage') }} x-data="modelViewer(@js($src), @js($label))">
    <div x-ref="stage" class="absolute inset-0"></div>
    @if ($poster)
        <img src="{{ $poster }}" alt="" x-show="state !== 'ready'" class="absolute inset-0 size-full object-cover opacity-35" loading="lazy">
    @endif
    <div x-show="state !== 'ready'" class="absolute inset-0 grid content-center justify-items-center gap-2.5 p-4 text-center text-zinc-100">
        <x-ui.icon name="box" class="size-8 opacity-80" />
        <button type="button" x-show="state === 'idle' || state === 'failed'" @click="load()"
                class="inline-flex h-10 cursor-pointer items-center gap-2 rounded bg-primary px-4 font-semibold text-primary-foreground hover:bg-primary-hover">
            <x-ui.icon name="rotate-3d" /> <span x-text="state === 'failed' ? 'Try again' : 'View in 3D'">{{ __('View in 3D') }}</span>
        </button>
        <p x-show="state === 'idle'" class="text-sm text-zinc-300">{{ $label }}@if ($size) {{ __('· .glb, :size', ['size' => $size]) }}@endif{{ __('. It downloads when you press the button.') }}</p>
        <p x-show="state === 'loading'" x-cloak class="flex items-center gap-2.5 text-sm" role="status">
            <span class="size-4 animate-spin rounded-full border-2 border-zinc-500 border-t-primary"></span> {{ __('Loading the 3D model…') }}
        </p>
        <p x-show="state === 'failed'" x-cloak class="text-sm" role="alert">{{ __('The 3D model could not be shown on this device.') }}</p>
    </div>
    <p x-show="state === 'ready'" x-cloak class="pointer-events-none absolute top-3 left-3 text-xs text-zinc-400">{{ __('Drag to turn, scroll to zoom.') }}</p>
</div>
