{{--
    APX UI · Select (native, so it works on every phone and screen reader).
    Pass <option> elements in the slot, or an `options` array of value => label.
--}}
@props(['options' => [], 'placeholder' => null, 'invalid' => false])

<div class="relative">
    <select @if ($invalid) aria-invalid="true" @endif
            {{ $attributes->class([
                'block h-11 w-full appearance-none rounded border border-input bg-card pl-3 pr-10 text-base text-foreground shadow-xs sm:text-sm',
                'focus-visible:border-ring focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-ring/30',
                'disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-70',
                'aria-invalid:border-destructive',
            ]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
        {{ $slot }}
    </select>
    <x-lucide-chevron-down class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
</div>
