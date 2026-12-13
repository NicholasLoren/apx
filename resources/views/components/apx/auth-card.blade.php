{{-- APX · Auth card: the centred panel used by every sign-in screen. --}}
@props(['title', 'description' => null])

<div class="mx-auto w-full max-w-md px-4 py-12 sm:py-16">
    <h1 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
    @if ($description)
        <p class="mt-2 text-muted-foreground">{{ $description }}</p>
    @endif
    <div class="mt-8 rounded-lg border border-border bg-card p-6 shadow-xs sm:p-8">
        {{ $slot }}
    </div>
    @isset($below)
        <p class="mt-6 text-center text-sm text-muted-foreground">{{ $below }}</p>
    @endisset
</div>
