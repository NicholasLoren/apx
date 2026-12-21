@php use App\Support\HomeContent; @endphp

<x-layouts::app :title="__('Specimen catalogue')"
    :description="__('Photographs of the minerals found in Uganda, from copper and cassiterite to columbite-tantalite and monazite, with where each occurs.')">
    <x-apx.page-header :title="__('Specimen catalogue')" :eyebrow="__('Atlas')"
        :lead="__('Real photographs of each mineral, with where it is found in Uganda. Photos are openly licensed; credits are under each one.')" />

    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12">
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-4">
            @foreach (HomeContent::specimens() as $s)
                @php $photo = HomeContent::photos()[$s['image']]; @endphp
                <li>
                    <figure class="m-0 h-full rounded border border-border bg-card p-1 shadow-panel">
                        <div class="aspect-square overflow-hidden rounded-[2px] bg-muted bg-cover bg-center" style="background-image:url({{ $photo['placeholder'] }})">
                            <img src="{{ asset('images/specimens/'.$s['image'].'.webp') }}" loading="lazy" decoding="async" alt="{{ __(':value specimen', ['value' => $s['name']]) }}"
                                 width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" class="apx-lazy size-full object-cover">
                        </div>
                        <figcaption class="px-2.5 pt-2.5 pb-2">
                            <h2 class="text-[17px] font-bold [font-stretch:100%] tracking-normal">{{ $s['name'] }}</h2>
                            <span class="text-sm text-muted-foreground">{{ __('Uganda: :value', ['value' => $s['where']]) }}</span>
                            <small class="mt-1.5 block text-xs text-muted-foreground">{{ $photo['author'] ?: __('Unknown') }}, {{ $photo['license'] }}, <a href="{{ $photo['source'] }}" rel="noopener">{{ __('source') }}</a></small>
                        </figcaption>
                    </figure>
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts::app>
