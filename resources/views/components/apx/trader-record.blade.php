{{--
    APX · A trader's record on the exchange (FR-76): completed orders, completion
    rate, rating, how fast they reply, and how long they have been a member.
    record: App\Support\Exchange\Reputation::for($user)
--}}
@props(['record', 'compact' => false])

@php $response = \App\Support\Exchange\Reputation::responseLabel($record['response_minutes']); @endphp

<p {{ $attributes->class('flex flex-wrap gap-x-3 gap-y-0.5 text-[13px] text-muted-foreground') }}>
    @if ($record['level'] ?? null) <span class="inline-flex items-center gap-1 font-semibold text-up"><x-ui.icon name="badge-check" class="size-3.5" /> {{ $record['level'] }}</span> @endif
    <span><b class="font-semibold text-foreground">{{ $record['completed'] }}</b> {{ __(':value completed', ['value' => Str::plural('order', $record['completed'])]) }}</span>
    @if ($record['rate'] !== null) <span><b class="font-semibold text-foreground">{{ $record['rate'] }}%</b> {{ __('completion') }}</span> @endif
    @if ($record['stars'] !== null) <span><b class="font-semibold text-foreground">{{ number_format($record['stars'], 1) }}★</b> {{ __('from :value', ['value' => $record['ratings']]) }}</span> @endif
    @unless ($compact)
        @if ($response) <span>{{ $response }}</span> @endif
        @if ($record['since']) <span>{{ __('Member since :value', ['value' => $record['since']]) }}</span> @endif
    @endunless
</p>
