{{--
    APX UI · Number input. Shows thousands and decimal separators as you type (from Settings →
    Numbers, money and dates); Livewire receives the plain number ("1250000.5"). Arrow keys
    step by 1 (Shift: 10). Put wire:model on the component as on any input.

    <x-ui.number-input id="tonnage" wire:model.live.blur="tonnage" :decimals="2" suffix="t" />

    decimals: null = any, 0 = whole numbers. negative: allow a minus sign. :grouping="false" for years and codes.
--}}
@props(['id' => null, 'grouping' => true, 'decimals' => null, 'prefix' => null, 'suffix' => null, 'invalid' => false, 'negative' => false, 'placeholder' => null, 'disabled' => false])

@php
    $sep = App\Support\Format::separators();
    $model = $attributes->whereStartsWith('wire:model');
    $affix = 'flex items-center bg-card-head px-3 text-[15px] text-muted-foreground whitespace-nowrap';
@endphp

<div {{ $model }} x-data="numberInput({ decimals: @js($decimals), thousands: @js($sep['thousands']), decimal: @js($sep['decimal']), negative: @js((bool) $negative), grouping: @js((bool) $grouping) })" x-modelable="value"
     {{ $attributes->whereDoesntStartWith('wire:model') }}>
    <div @class(['flex h-11 w-full overflow-hidden rounded border bg-card shadow-inset transition-[border-color,box-shadow] duration-150 focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20',
        'border-destructive ring-3 ring-destructive/20' => $invalid, 'border-input' => ! $invalid, 'opacity-70' => $disabled])>
        @if ($prefix) <span class="{{ $affix }} border-r border-border" aria-hidden="true">{{ $prefix }}</span> @endif
        <input type="text" inputmode="{{ $decimals === 0 ? 'numeric' : 'decimal' }}" id="{{ $id }}" x-ref="input" autocomplete="off" spellcheck="false"
               :value="shown" @keydown="guard($event)" @input="type($event)" @blur="blur(); $root.dispatchEvent(new Event('blur')); $root.dispatchEvent(new Event('change'))"
               @keydown.arrow-up.prevent="step($event.shiftKey ? 10 : 1)" @keydown.arrow-down.prevent="step($event.shiftKey ? -10 : -1)"
               @if ($placeholder) placeholder="{{ $placeholder }}" @endif @disabled($disabled) @if ($invalid) aria-invalid="true" @endif
               @if ($prefix || $suffix) aria-description="{{ trim(($prefix ? __('In :unit', ['unit' => $prefix]) : '').' '.($suffix ? __('in :unit', ['unit' => $suffix]) : '')) }}" @endif
               class="h-full min-w-0 flex-1 bg-transparent px-3 text-base text-foreground tabular-nums placeholder:text-muted-foreground focus:outline-none disabled:cursor-not-allowed">
        @if ($suffix) <span class="{{ $affix }} border-l border-border" aria-hidden="true">{{ $suffix }}</span> @endif
    </div>
    <p x-show="note" x-text="note" x-cloak class="mt-1.5 text-sm text-muted-foreground" role="status"></p>
</div>
