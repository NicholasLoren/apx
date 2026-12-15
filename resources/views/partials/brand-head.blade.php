{{-- Site icons, colours and typefaces from Settings → Branding (App\Support\Brand). --}}
@php $settings = app(App\Support\Settings\Settings::class); @endphp
@if ($settings->get('branding.favicon'))
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $settings->imageUrl('branding.favicon', 'icon32') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ $settings->imageUrl('branding.favicon', 'icon192') }}">
    <link rel="apple-touch-icon" href="{{ $settings->imageUrl('branding.favicon', 'icon180') }}">
@else
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
@endif
<meta name="theme-color" content="{{ setting('branding.accent') }}">
<style>{!! App\Support\Brand::css() !!}</style>
