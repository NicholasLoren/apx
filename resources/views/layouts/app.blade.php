@props([
    'title' => null,
    'description' => 'Uganda\'s minerals, markets and experts in one place: a mineral atlas with prices, a moderated marketplace for ore, tailings, claims and equipment, and checked geology and governance professionals.',
    'canonical' => null,
    'noindex' => false,
    'bare' => false, // focused screens (sign-in): no site header or footer
])

@php
    $fullTitle = $title ? $title.' · '.config('app.name') : config('app.name').' · Uganda\'s minerals, markets and experts';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Apply a stored theme before first paint (no flash). --}}
        <script>try{var t=localStorage.getItem('apx-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>

        <title>{{ $fullTitle }}</title>
        <meta name="description" content="{{ $description }}">
        <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
        @if ($noindex || ! (config('app.indexable') ?? app()->isProduction()))
            <meta name="robots" content="noindex, nofollow">
        @endif

        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
        <meta property="og:type" content="website">
        {{ $head ?? '' }}

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-dvh flex-col">
        <a href="#main" class="absolute -top-16 left-3 z-[99] rounded bg-card px-3.5 py-2.5 focus:top-3">Skip to content</a>

        @unless ($bare)
            @include('partials.utility-bar')
            @include('partials.header')
            {{ $beforeMain ?? '' }}
        @endunless

        <main id="main" class="flex-1">
            @php
                // Fortify returns status codes; password-reset statuses are already sentences.
                $status = match (session('status')) {
                    null, 'verification-link-sent' => null,
                    'profile-information-updated' => 'Your profile has been updated.',
                    'password-updated' => 'Your password has been changed.',
                    default => session('status'),
                };
            @endphp
            @if ($status && ! $bare)
                <div class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pt-6">
                    <x-ui.alert variant="success">{{ $status }}</x-ui.alert>
                </div>
            @endif

            {{ $slot }}
        </main>

        @unless ($bare)
            @include('partials.footer')
        @endunless
        <x-apx.cookie-banner />

        @livewireScriptConfig
    </body>
</html>
