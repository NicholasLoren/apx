{{-- APX · Section: full-width band with consistent width, an H2, intro and optional actions. --}}
@props(['title' => null, 'intro' => null, 'id' => null])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class('py-[clamp(24px,3.5vw,48px)]') }}>
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)]">
        @if ($title || isset($actions))
            <div class="mb-4 flex flex-wrap items-end gap-4">
                <div>
                    @if ($title)
                        <h2 data-reveal class="text-[clamp(24px,2.6vw,32px)] font-extrabold">{{ $title }}</h2>
                    @endif
                    @if ($intro)
                        <p class="mt-1.5 max-w-[64ch] text-muted-foreground">{{ $intro }}</p>
                    @endif
                </div>
                @isset($actions)
                    <span class="flex-1"></span>{{ $actions }}
                @endisset
            </div>
        @endif
        {{ $slot }}
    </div>
</section>
