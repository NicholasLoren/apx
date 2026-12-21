{{--
    APX UI · Menu item. `href` makes a link; `danger` colours destructive actions.
    `key` shows a shortcut (Enter, O, E, Del): in data tables the row's keys run the
    item with that key. `copy` copies the text (a link) instead of running an action;
    `copy-here` copies the address of the page as it is now (filters included).
    The same items appear in the right-click menu (x-ui.context-menu).
--}}
@props(['icon' => null, 'href' => null, 'danger' => false, 'key' => null, 'copy' => null, 'copyHere' => false])

@php $cls = 'flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-[15px] hover:bg-card-head hover:no-underline focus:bg-card-head focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 '.($danger ? 'text-destructive' : 'text-foreground'); @endphp
@php
    $copied = $copy === null && ! $copyHere ? null
        : 'navigator.clipboard.writeText('.($copyHere ? 'location.href' : Js::from($copy)).').then(() => $dispatch(\'toast\', { message: '.Js::from(__('Link copied')).' }), () => $dispatch(\'toast\', { message: '
            .Js::from($copyHere ? __('Copying is blocked here. Copy the address from the address bar.') : __('Copying is blocked here. Select the link and copy it by hand.')).' }))';
@endphp

@if ($href)
    <a role="menuitem" href="{{ $href }}" @if ($key) data-key="{{ $key }}" @endif @if ($danger) data-danger @endif {{ $attributes->class($cls) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4 opacity-70" />@endif <span data-label class="flex-1">{{ $slot }}</span>
        @if ($key)<kbd class="pl-4 font-mono text-xs text-muted-foreground">{{ $key }}</kbd>@endif
    </a>
@else
    <button role="menuitem" type="button" @if ($key) data-key="{{ $key }}" @endif @if ($danger) data-danger @endif @if ($copied) x-on:click="{{ $copied }}" @endif {{ $attributes->class($cls) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4 opacity-70" />@endif <span data-label class="flex-1">{{ $slot }}</span>
        @if ($key)<kbd class="pl-4 font-mono text-xs text-muted-foreground">{{ $key }}</kbd>@endif
    </button>
@endif
