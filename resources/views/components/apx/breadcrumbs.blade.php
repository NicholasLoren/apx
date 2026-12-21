{{--
    APX · Breadcrumbs with schema.org BreadcrumbList markup. The last item is the current page.
    <x-apx.breadcrumbs :items="[__('Atlas') => route('atlas.index'), __('Copper') => null]" />
--}}
@props(['items'])

<nav aria-label="{{ __('Breadcrumb') }}" {{ $attributes->class('text-sm') }}>
    <ol class="flex flex-wrap items-center gap-1.5 text-muted-foreground" itemscope itemtype="https://schema.org/BreadcrumbList">
        <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="flex items-center gap-1.5">
            <a href="{{ route('home') }}" itemprop="item" class="inline-flex items-center"><span itemprop="name">{{ __('Home') }}</span></a>
            <meta itemprop="position" content="1">
        </li>
        @foreach ($items as $text => $href)
            <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="flex items-center gap-1.5">
                <x-ui.icon name="chevron-right" class="size-3.5" />
                @if ($href)
                    <a href="{{ $href }}" itemprop="item" class="inline-flex items-center"><span itemprop="name">{{ $text }}</span></a>
                @else
                    <span itemprop="name" aria-current="page" class="text-foreground">{{ $text }}</span>
                @endif
                <meta itemprop="position" content="{{ $loop->iteration + 1 }}">
            </li>
        @endforeach
    </ol>
</nav>
