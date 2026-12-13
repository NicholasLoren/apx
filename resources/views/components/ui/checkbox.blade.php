{{-- APX UI · Checkbox with its label. The whole row is the touch target. --}}
@props(['label', 'description' => null, 'id' => null])

@php $id ??= 'cb-'.\Illuminate\Support\Str::random(8); @endphp

<label for="{{ $id }}" class="flex min-h-11 cursor-pointer items-start gap-3 py-2 text-sm">
    <input type="checkbox" id="{{ $id }}"
           {{ $attributes->class('mt-0.5 size-5 shrink-0 rounded-sm border-input accent-primary') }}>
    <span>
        <span class="font-medium text-foreground">{{ $label }}</span>
        @if ($description)
            <span class="block text-muted-foreground">{{ $description }}</span>
        @endif
    </span>
</label>
