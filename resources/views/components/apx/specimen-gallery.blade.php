{{--
    APX · Specimen gallery: native horizontal scroller with snap.
    Photos load only when they scroll into view (data-src + IntersectionObserver in lazy.js).
--}}
@props(['specimens'])

<div x-data class="space-y-4">
    <div class="flex justify-end">
        <div class="inline-flex overflow-hidden rounded border border-border bg-card" role="group" aria-label="{{ __('Scroll specimens') }}">
            <button type="button" class="h-10 px-3.5 text-sm font-semibold" @click="$refs.track.scrollBy({ left: -$refs.track.clientWidth * .8, behavior: 'smooth' })">{{ __('‹ Previous') }}</button>
            <button type="button" class="h-10 border-l border-border px-3.5 text-sm font-semibold" @click="$refs.track.scrollBy({ left: $refs.track.clientWidth * .8, behavior: 'smooth' })">{{ __('Next ›') }}</button>
        </div>
    </div>
    <div x-ref="track" tabindex="0" aria-label="{{ __('Specimen photos') }}"
         @keydown.right.prevent="$el.scrollBy({ left: $el.clientWidth * .8, behavior: 'smooth' })"
         @keydown.left.prevent="$el.scrollBy({ left: -$el.clientWidth * .8, behavior: 'smooth' })"
         class="apx-scroller relative grid auto-cols-[clamp(200px,22vw,260px)] grid-flow-col gap-4 pb-2.5">
        @foreach ($specimens as $s)
            @php $photo = \App\Support\HomeContent::photos()[$s['image']]; @endphp
            <figure class="m-0 rounded border border-border bg-card p-1 shadow-panel">
                <div class="aspect-square overflow-hidden rounded-[2px] bg-muted bg-cover bg-center" style="background-image:url({{ $photo['placeholder'] }})">
                    <img data-src="{{ asset('images/specimens/'.$s['image'].'.webp') }}" alt="{{ __(':value specimen', ['value' => $s['name']]) }}" decoding="async"
                         width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" class="apx-lazy size-full object-cover">
                </div>
                <figcaption class="px-2.5 pt-2.5 pb-2">
                    <h3 class="text-[17px] font-bold [font-stretch:100%] tracking-normal">{{ $s['name'] }}</h3>
                    <span class="text-sm text-muted-foreground">{{ __('Uganda: :value', ['value' => $s['where']]) }}</span>
                </figcaption>
            </figure>
        @endforeach
    </div>
</div>
