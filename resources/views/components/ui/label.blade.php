{{-- APX UI · Label --}}
@props(['for' => null, 'required' => false])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->class('block text-[15px] font-semibold text-foreground') }}>
    {{ $slot }}
    @if ($required)
        <span class="text-destructive" aria-hidden="true">*</span>
    @endif
</label>
