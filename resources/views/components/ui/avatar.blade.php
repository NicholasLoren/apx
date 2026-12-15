{{--
    APX UI · Avatar: a person's profile photo, or their initials on the action colour.
    Decorative by default (the name is written next to it); pass `label` when it stands alone.
    <x-ui.avatar :user="$user" class="size-9 text-sm" />
    <x-ui.avatar name="Ann Mukasa" class="size-10" />
--}}
@props(['user' => null, 'name' => null, 'src' => null, 'label' => null])

@php
    $name ??= $user?->name ?? '';
    $src ??= $user?->avatarUrl();
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $label ?? '' }}" width="160" height="160" loading="lazy" decoding="async"
         {{ $attributes->class('flex-none rounded-full bg-muted object-cover') }}>
@else
    <span @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
          {{ $attributes->class('grid flex-none place-items-center rounded-full bg-primary font-bold text-primary-foreground') }}>{{ $initials }}</span>
@endif
