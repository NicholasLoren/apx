{{--
    APX UI · Field: label + control + hint + error, with aria wiring.
    Give the control id="{{ $for }}" and, when relevant, aria-describedby="{{ $for }}-hint {{ $for }}-error".
    The `error` prop defaults to the validation error for `for`, so Livewire and plain forms both work.
--}}
@props(['label', 'for', 'hint' => null, 'error' => null, 'required' => false])

@php $error ??= $errors->first($for); @endphp

<div {{ $attributes->class('space-y-1.5') }}>
    <x-ui.label :for="$for" :required="$required">{{ $label }}</x-ui.label>
    {{ $slot }}
    @if ($hint)
        <p id="{{ $for }}-hint" class="text-sm text-muted-foreground">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $for }}-error" class="flex items-center gap-1.5 text-sm font-medium text-destructive" role="alert">
            <x-lucide-circle-alert class="size-4 shrink-0" aria-hidden="true" />
            {{ $error }}
        </p>
    @endif
</div>
