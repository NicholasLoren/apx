<x-layouts::app :title="__('Districts of Uganda')"
    :description="__('Every district in Uganda with its counties, and the minerals recorded there in the national inventory.')">
    <x-apx.page-header :title="__('Districts')" :eyebrow="__('Atlas')"
        :lead="__('Uganda\'s districts with their counties and sub-counties, and the minerals recorded in each. Pick a district to see what is there.')" />

    <div class="mx-auto max-w-[1240px] space-y-4 px-[max(16px,3vw)] pb-12" x-data="{ q: '', only: false }">
        <div class="flex flex-wrap items-end gap-4">
            <x-ui.field :label="__('Find a district')" for="d-q" class="w-full max-w-sm">
                <x-ui.input id="d-q" type="search" x-model="q" :placeholder="__('e.g. Kasese')" autocomplete="off" />
            </x-ui.field>
            <x-ui.checkbox name="d-only" :label="__('Only districts with recorded minerals')" x-model="only" />
        </div>

        <ul class="grid gap-px overflow-hidden rounded border border-border bg-border shadow-panel sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($districts as $d)
                @php $here = $minerals[$d->slug] ?? []; @endphp
                <li class="bg-card" x-show="(! only || {{ $here ? 'true' : 'false' }}) && @js(mb_strtolower($d->name)).includes(q.trim().toLowerCase())">
                    <a href="{{ route('districts.show', $d->slug) }}" class="flex h-full flex-col gap-1 px-4 py-3 text-foreground hover:bg-card-head hover:no-underline">
                        <span class="flex items-baseline justify-between gap-2">
                            <b>{{ $d->name }}</b>
                            <span class="text-[13px] text-muted-foreground">{{ $d->counties_count }} {{ Str::plural('county', $d->counties_count) }}</span>
                        </span>
                        @if ($here)
                            <span class="text-sm text-muted-foreground">{{ implode(', ', $here) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="text-sm text-muted-foreground" x-cloak x-show="! [...$root.querySelectorAll('li')].some(li => li.style.display !== 'none')">
            {{ __('No district matches. Try another spelling, or') }} <a href="{{ route('book') }}">{{ __('ask our team') }}</a>.
        </p>

        <x-apx.sample-notice>
            {{ __(':count districts with their counties, sub-counties, parishes and villages (public administrative data, about 2018). Districts created since then, such as Terego, are added as they are confirmed. Minerals per district are kept in the atlas and start from the planning inventory.', ['count' => $districts->count()]) }}
        </x-apx.sample-notice>
    </div>
</x-layouts::app>
