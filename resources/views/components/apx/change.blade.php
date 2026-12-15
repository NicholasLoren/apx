{{-- APX · Price change with arrow, coloured up/down. Text, not colour alone, carries the meaning. --}}
@props(['value'])

@if ($value !== null)
    <span {{ $attributes->class(['font-mono text-[13px]', 'text-up' => $value > 0, 'text-down' => $value < 0, 'text-muted-foreground' => $value == 0]) }}>
        <span aria-hidden="true">{{ $value > 0 ? '▲' : ($value < 0 ? '▼' : '■') }}</span>
        <span class="sr-only">{{ $value > 0 ? 'up' : ($value < 0 ? 'down' : 'unchanged') }}</span>
        {{ \App\Support\Format::number(abs($value), 1) }}%
    </span>
@endif
