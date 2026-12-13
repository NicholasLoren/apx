@php
    $home = request()->routeIs('home') ? '' : route('home');
    $cols = [
        'Atlas' => [['Minerals', '#atlas'], ['Districts', '#atlas'], ['Prices', '#atlas'], ['Specimens', '#specimens']],
        'Marketplace' => [['Ore', '#market'], ['Tailings', '#market'], ['Claims', '#market'], ['Equipment', '#market']],
        'Services' => [['Geology', '#services'], ['Compliance', '#services'], ['Project management', '#services'], ['Experts', '#experts']],
    ];
    $photos = \App\Support\HomeContent::photos();
@endphp

<footer class="bg-bar text-[15px] text-zinc-400">
    <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-10 pb-6">
        <div class="grid grid-cols-2 gap-6 lg:grid-cols-[1.4fr_repeat(4,minmax(0,1fr))]">
            <div class="col-span-2 lg:col-span-1">
                <p class="text-xl font-extrabold text-white [font-stretch:125%]">APXTRACT</p>
                <p class="mt-2.5 max-w-[34ch]">Uganda's minerals, markets and experts in one place. Kampala, Uganda.</p>
            </div>
            @foreach ($cols as $heading => $links)
                <div>
                    <h2 class="mb-2.5 text-[15px] font-bold text-white [font-stretch:100%]">{{ $heading }}</h2>
                    <ul class="grid gap-1.5">
                        @foreach ($links as [$text, $anchor])
                            <li><a href="{{ $home.$anchor }}" class="text-zinc-300">{{ $text }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            <div>
                <h2 class="mb-2.5 text-[15px] font-bold text-white [font-stretch:100%]">Company</h2>
                <ul class="grid gap-1.5">
                    <li><span class="text-zinc-500">About (soon)</span></li>
                    <li><span class="text-zinc-500">Help centre (soon)</span></li>
                    <li><span class="text-zinc-500">Terms (soon)</span></li>
                    <li><span class="text-zinc-500">Privacy (soon)</span></li>
                </ul>
            </div>
        </div>

        <details class="mt-4 text-[13px]">
            <summary class="cursor-pointer text-zinc-300">Photo credits</summary>
            <ul class="mt-2 grid gap-1">
                @foreach ($photos as $name => $p)
                    <li>{{ \Illuminate\Support\Str::headline($name) }}: {{ $p['author'] ?: 'Unknown' }}, {{ $p['license'] }}, <a href="{{ $p['source'] }}" rel="noopener" class="text-zinc-300">Wikimedia Commons</a></li>
                @endforeach
            </ul>
        </details>

        <div class="mt-8 flex flex-wrap justify-between gap-4 border-t border-zinc-800 pt-4 text-[13px]">
            <span>&copy; {{ now()->year }} APXTRACT. Prices are indicative and are not an offer to buy or sell.</span>
        </div>
    </div>
</footer>
