{{--
    APX UI · Icon. Lucide icons rendered server-side as inline SVG.
    Decorative by default; pass `label` to give a meaningful icon an accessible name.
    Other attributes (wire:loading, x-show …) are forwarded to the <svg>.
--}}
@props(['name', 'label' => null])

@php
    $a11y = $label
        ? ['role' => 'img', 'aria-label' => $label]
        : ['aria-hidden' => 'true', 'focusable' => 'false'];
@endphp

{{ svg('lucide-'.$name, $attributes->get('class', 'size-4'), array_merge($attributes->except('class')->getAttributes(), $a11y)) }}
