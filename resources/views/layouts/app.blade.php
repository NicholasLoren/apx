@props([
    'title' => null,
    'description' => 'Uganda\'s minerals, markets and experts in one place: a mineral atlas with live prices, a moderated marketplace, and vetted geology and governance professionals.',
    'canonical' => null,
    'noindex' => false,
])

@php
    $fullTitle = $title ? $title.' · '.config('app.name') : config('app.name').' · Uganda\'s minerals platform';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $fullTitle }}</title>
        <meta name="description" content="{{ $description }}">
        <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
        @if ($noindex || ! app()->isProduction())
            <meta name="robots" content="noindex, nofollow">
        @endif

        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
        <meta property="og:type" content="website">
        {{ $head ?? '' }}

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-dvh flex-col">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-card focus:px-4 focus:py-2 focus:shadow">
            Skip to content
        </a>

        @include('partials.header')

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
            @if ($status)
                <div class="mx-auto max-w-6xl px-4 pt-6 sm:px-6">
                    <x-ui.alert variant="success">{{ $status }}</x-ui.alert>
                </div>
            @endif

            {{ $slot }}
        </main>

        @include('partials.footer')

        @livewireScriptConfig
    </body>
</html>
