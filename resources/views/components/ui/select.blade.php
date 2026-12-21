{{--
    APX UI · Select (native, so it works on every phone and screen reader).
    Pass <option> elements in the slot, or an `options` array of value => label. Labels go
    through __(), so label lists kept in constants (marked #[Translatable]) are translated.
--}}
@props(['options' => [], 'placeholder' => null, 'invalid' => false])

<div class="relative">
    <select @if ($invalid) aria-invalid="true" @endif
            {{ $attributes->class('h-11 appearance-none pl-3 pr-10 block w-full rounded border border-input bg-card text-base text-foreground shadow-inset transition-[border-color,box-shadow] duration-150
           placeholder:text-muted-foreground
           focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20
           disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-70
           aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20') }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $label)
            <option value="{{ $value }}">{{ __($label) }}</option>
        @endforeach
        {{ $slot }}
    </select>
    <x-lucide-chevron-down class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
</div>
