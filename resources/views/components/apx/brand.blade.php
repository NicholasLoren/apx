{{--
    APX · The platform's logo and name, from Settings → Branding. Without an uploaded logo it
    shows the crystal mark. `on-dark` picks the dark-mode logo on dark panels (footer, sign-in).
    <x-apx.brand mark="size-[26px]" />
--}}
@props(['mark' => 'size-[26px]', 'onDark' => false])

@php
    $logo = setting('branding.logo');
    $logoDark = setting('branding.logo_dark') ?: $logo;
    $name = config('app.name');
    $showName = setting('branding.show_name') || ! $logo;
@endphp

@if ($logo)
    @if ($onDark)
        <img src="{{ $logoDark }}" alt="{{ $showName ? '' : $name }}" class="h-8 w-auto max-w-44 object-contain">
    @else
        <img src="{{ $logo }}" alt="{{ $showName ? '' : $name }}" class="apx-logo-light h-8 w-auto max-w-44 object-contain">
        <img src="{{ $logoDark }}" alt="{{ $showName ? '' : $name }}" class="apx-logo-dark h-8 w-auto max-w-44 object-contain">
    @endif
@else
    <x-apx.logo :class="$mark" />
@endif
@if ($showName) <span {{ $attributes }}>{{ $name }}</span> @endif
