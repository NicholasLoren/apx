{{--
    APX UI · Help link (FR-03). Opens the Help Center article that explains a screen or step.
    Without a slug it picks the article for the current screen (App\Support\Content\Help),
    falling back to the Help Center. Icon-only in toolbars; with text inline.
    <x-ui.help-link slug="exchange-orders">How ordering works</x-ui.help-link>
    <x-ui.help-link icon-only />
--}}
@props(['slug' => null, 'iconOnly' => false, 'label' => null])
@php
    $label ??= __('Help for this page');
    $href = App\Support\Content\Help::url($slug);
@endphp

@if ($iconOnly)
    <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}"
       {{ $attributes->class('grid size-10 pointer-coarse:size-11 place-items-center rounded text-muted-foreground hover:bg-card-head hover:text-foreground hover:no-underline') }}>
        <x-ui.icon name="circle-help" class="size-[18px]" />
    </a>
@else
    <a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-1.5 text-sm font-semibold') }}>
        <x-ui.icon name="circle-help" class="size-4 flex-none" /> <span>{{ $slot->isEmpty() ? __('How this works') : $slot }}</span>
    </a>
@endif
