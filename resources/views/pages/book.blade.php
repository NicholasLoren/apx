<x-layouts::app :title="__('Book a consultation')"
    :description="__('Tell us about your mineral project in Uganda. A coordinator replies within one working day with next steps and the right specialist.')">
    <x-apx.page-header :title="__('Book a consultation')" :eyebrow="__('Talk to our team')"
        :lead="__('Tell us about the project. A coordinator in Kampala replies within one working day.')" />

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <x-ui.card :title="__('Your request')">
            <livewire:consultations.request-form source="book" :preselect="request()->query('service')" />
        </x-ui.card>

        <aside class="grid gap-6">
            <x-ui.card :title="__('What happens next')">
                <ol class="grid gap-3">
                    @foreach ([__('A coordinator reads your request and calls or emails you within one working day.'), __('We agree the scope and introduce the specialist who will do the work.'), 'You get a written quote before any work starts.'] as $i => $step)
                        <li class="flex gap-3"><span class="font-mono text-sm text-muted-foreground">0{{ $i + 1 }}</span> {{ $step }}</li>
                    @endforeach
                </ol>
            </x-ui.card>
            <x-ui.card :title="__('Services')">
                <ul class="grid gap-1.5">
                    @foreach (\App\Support\HomeContent::services() as $s)
                        <li><a href="{{ $s['url'] }}">{{ $s['title'] }}</a></li>
                    @endforeach
                </ul>
            </x-ui.card>
        </aside>
    </div>
</x-layouts::app>
