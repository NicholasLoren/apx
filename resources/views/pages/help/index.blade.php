{{-- Help Center (FR-03): published articles by topic, from Dashboard → Pages. --}}
<x-layouts::app title="Help Center"
    description="How APXTRACT works: accounts, consultations, listing and selling, enquiries, identity checks and payments.">
    <x-apx.page-header title="Help Center" eyebrow="Support"
        lead="How APXTRACT works, step by step. Can't find what you need? Ask us through the consultation form.">
        <x-slot:actions><x-ui.button variant="default" :href="route('book')">Contact us</x-ui.button></x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] gap-6 px-[max(16px,3vw)] pb-14 md:grid-cols-2">
        @forelse ($sections as $section => $articles)
            <x-ui.card :title="App\Models\Page::SECTIONS[$section] ?? 'More help'">
                <ul class="grid gap-4">
                    @foreach ($articles as $article)
                        <li>
                            <a href="{{ route('help.show', $article->slug) }}" class="font-semibold">{{ $article->title }}</a>
                            <p class="mt-0.5 text-[15px] text-muted-foreground">{{ $article->summary }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @empty
            <x-ui.empty icon="life-buoy" title="No articles yet" class="md:col-span-2">Ask us anything through the <a href="{{ route('book') }}">consultation form</a>.</x-ui.empty>
        @endforelse
    </div>
</x-layouts::app>
