{{--
    Settings sections and dropdown lists, shared by the settings and dropdown-list pages.
    Each is its own page. $groups: the settings sections this person may see;
    $group / $list: the open one; $lists: whether the dropdown lists show.
--}}
@php
    $group ??= null;
    $list ??= null;
    $item = 'flex w-full items-center gap-2.5 px-3.5 py-3 text-left text-[15px] text-foreground hover:bg-card-head hover:no-underline aria-[current=page]:bg-card-head aria-[current=page]:font-bold aria-[current=page]:shadow-[inset_3px_0_0_var(--apx-cta)]';
    $urls = collect($groups)->mapWithKeys(fn ($g, $key) => [route('dashboard.settings.group', $key) => $g[0]])->all()
        + ($lists ? collect(App\Support\Lists\Lists::LISTS)->mapWithKeys(fn ($l, $key) => [route('dashboard.settings.list', $key) => 'List: '.$l[0]])->all() : []);
    $here = $list ? route('dashboard.settings.list', $list) : route('dashboard.settings.group', $group);
@endphp

<nav aria-label="{{ __('Settings sections') }}" class="grid gap-4 max-lg:hidden">
    @if ($groups)
        <ul class="overflow-hidden rounded border border-border bg-card shadow-panel">
            @foreach ($groups as $key => [$label, , , $icon])
                <li class="border-b border-border-soft last:border-0">
                    <a href="{{ route('dashboard.settings.group', $key) }}" wire:navigate @if ($key === $group) aria-current="page" @endif class="{{ $item }}">
                        <x-ui.icon :name="$icon" class="size-4 text-muted-foreground" /> {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($lists)
        <div>
            <h2 class="mb-1.5 px-1 text-sm font-semibold text-muted-foreground">{{ __('Dropdown lists') }}</h2>
            <ul class="overflow-hidden rounded border border-border bg-card shadow-panel">
                @foreach (App\Support\Lists\Lists::LISTS as $key => [$label])
                    <li class="border-b border-border-soft last:border-0">
                        <a href="{{ route('dashboard.settings.list', $key) }}" wire:navigate @if ($key === $list) aria-current="page" @endif class="{{ $item }}">
                            <x-ui.icon name="list" class="size-4 text-muted-foreground" /> {{ $label }}
                        </a>
                    </li>
                @endforeach
                <li class="border-b border-border-soft last:border-0">
                    <a href="{{ route('dashboard.settings.districts') }}" wire:navigate class="{{ $item }}"><x-ui.icon name="map-pin" class="size-4 text-muted-foreground" /> {{ __('Districts') }}</a>
                </li>
                <li class="border-b border-border-soft last:border-0">
                    <a href="{{ route('dashboard.settings.vetting') }}" wire:navigate class="{{ $item }}"><x-ui.icon name="list-checks" class="size-4 text-muted-foreground" /> {{ __('Listing checks') }}</a>
                </li>
            </ul>
        </div>
    @endif
</nav>
<div class="lg:hidden">
    <x-ui.field :label="__('Section')" for="settings-section">
        <x-ui.select id="settings-section" :options="$urls" x-data data-here="{{ $here }}" x-init="$el.value = $el.dataset.here" x-on:change="Livewire.navigate($event.target.value)" />
    </x-ui.field>
</div>
