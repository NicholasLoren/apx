{{--
    APX · Dashboard layout (D-11): one dashboard for every signed-in user.
    Dark side menu that follows permissions (App\Support\Dashboard\Menu), a top
    bar with the account menu, then breadcrumbs, the page heading and content.
    The menu can shrink to icons on desktop (remembered) and slides in on phones.

    <x-layouts::dashboard title="Invitations" lead="…" :crumbs="['People' => null, 'Invitations' => null]">
--}}
@props(['title', 'lead' => null, 'crumbs' => []])

@php
    use App\Support\Dashboard\Menu;
    use App\Support\Dashboard\Queues;

    $user = auth()->user();
    $menu = Menu::for($user, Queues::counts($user));
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $roleNames = $user->getRoleNames()->map(fn ($r) => App\Enums\Role::tryFrom($r)?->label() ?? $r);
    $mainRole = collect(App\Enums\Role::cases())->first(fn ($r) => $user->hasRole($r->value))?->label() ?? 'Member';
@endphp

<x-layouts::app :title="$title" noindex bare>
    <div x-data="dashboardShell" class="min-h-dvh lg:grid lg:grid-cols-[var(--side)_minmax(0,1fr)]" style="--side: 248px" :style="{ '--side': rail ? '64px' : '248px' }">
        {{-- Side menu --}}
        <div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-black/50 lg:hidden" @click="drawer = false"></div>
        <aside id="dash-menu" aria-label="Dashboard menu"
               class="fixed inset-y-0 left-0 z-50 flex w-[272px] -translate-x-full flex-col bg-bar text-bar-foreground transition-transform duration-200 lg:sticky lg:top-0 lg:h-dvh lg:w-auto lg:translate-x-0"
               :class="drawer && 'translate-x-0'" @keydown.escape="drawer = false">
            <div class="flex h-14 flex-none items-center gap-2 border-b border-white/10 px-5" :class="rail && 'lg:justify-center lg:px-0'">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-lg font-extrabold tracking-[0.02em] text-white [font-stretch:125%] hover:no-underline">
                    <x-apx.logo class="size-6 flex-none" /> <span :class="rail && 'lg:sr-only'">APXTRACT</span>
                </a>
                <span class="flex-1"></span>
                <button type="button" class="grid size-9 cursor-pointer place-items-center rounded text-zinc-300 hover:bg-white/10 lg:hidden" @click="drawer = false" aria-label="Close menu">
                    <x-ui.icon name="x" class="size-5" />
                </button>
            </div>

            <nav class="min-h-0 flex-1 overflow-y-auto py-3 [scrollbar-width:thin]">
                @foreach ($menu as $section)
                    <div @if ($section['group']) x-data="{ open: ! closed.includes(@js($section['group'])) }" @endif class="mb-1">
                        @if ($section['group'])
                            <button type="button" class="flex w-full cursor-pointer items-center px-5 pt-3 pb-1.5 text-[13px] font-semibold text-zinc-400 hover:text-white"
                                    :class="rail && 'lg:hidden'" :aria-expanded="open.toString()" @click="open = ! open; toggleGroup(@js($section['group']), open)">
                                {{ $section['group'] }}
                                <x-ui.icon name="chevron-down" class="ml-auto size-4 transition-transform" ::class="! open && '-rotate-90'" />
                            </button>
                        @endif
                        <ul @if ($section['group']) x-show="open || rail" x-collapse @endif>
                            @foreach ($section['items'] as $item)
                                <li>
                                    @if ($item['url'])
                                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                           title="{{ $item['label'] }}" x-bind:title="rail ? @js($item['label']) : null"
                                           @class([
                                               'relative flex min-h-11 items-center gap-3 px-5 text-[15px] hover:no-underline',
                                               'bg-white/10 font-semibold text-white before:absolute before:inset-y-0 before:left-0 before:w-[3px] before:bg-primary' => $item['active'],
                                               'text-zinc-200 hover:bg-white/5 hover:text-white' => ! $item['active'],
                                           ]) :class="rail && 'lg:justify-center lg:px-0'">
                                            <x-ui.icon :name="$item['icon']" class="size-[18px] flex-none" />
                                            <span class="truncate" :class="rail && 'lg:sr-only'">{{ $item['label'] }}</span>
                                            @if ($item['count'])
                                                <span @class(['ml-auto rounded-full px-2 py-px text-xs font-bold', 'bg-primary text-primary-foreground' => $item['hot'], 'bg-white/15 text-white' => ! $item['hot']])
                                                      :class="rail && 'lg:absolute lg:top-1 lg:right-1.5 lg:ml-0 lg:px-1.5'">{{ $item['count'] }}</span>
                                            @endif
                                        </a>
                                    @else
                                        <span class="flex min-h-11 cursor-default items-center gap-3 px-5 text-[15px] text-zinc-400" title="{{ $item['label'] }}: coming soon"
                                              :class="rail && 'lg:justify-center lg:px-0'">
                                            <x-ui.icon :name="$item['icon']" class="size-[18px] flex-none opacity-60" />
                                            <span class="truncate" :class="rail && 'lg:sr-only'">{{ $item['label'] }}</span>
                                            <span class="ml-auto rounded-sm border border-white/15 px-1.5 text-[11px] font-semibold text-zinc-400" :class="rail && 'lg:hidden'">Soon</span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="hidden flex-none border-t border-white/10 lg:block">
                <button type="button" @click="toggleRail()" class="flex min-h-11 w-full cursor-pointer items-center gap-3 px-5 text-sm text-zinc-300 hover:bg-white/5 hover:text-white"
                        :class="rail && 'justify-center px-0'" :aria-pressed="rail.toString()" aria-label="Shrink menu to icons">
                    <x-ui.icon name="panel-left-close" class="size-[18px]" x-show="! rail" />
                    <x-ui.icon name="panel-left-open" class="size-[18px]" x-show="rail" x-cloak />
                    <span x-show="! rail">Collapse</span>
                </button>
            </div>
        </aside>

        {{-- Page --}}
        <div class="flex min-w-0 flex-col">
            <header class="sticky top-0 z-30 flex h-14 flex-none items-center gap-3 border-b border-border bg-card px-[max(16px,2vw)]">
                <button type="button" class="-ml-2 grid size-11 cursor-pointer place-items-center rounded hover:bg-card-head lg:hidden" @click="drawer = true"
                        aria-controls="dash-menu" :aria-expanded="drawer.toString()" aria-label="Open menu">
                    <x-ui.icon name="menu" class="size-5" />
                </button>
                <a href="{{ route('home') }}" class="hidden items-center gap-1.5 text-sm text-muted-foreground sm:flex">
                    <x-ui.icon name="globe" class="size-4" /> Public site
                </a>
                <span class="flex-1"></span>
                <button type="button" x-data="themeToggle" @click="toggle($event)" class="grid size-10 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card-head hover:text-foreground"
                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" aria-label="Switch colour theme">
                    <x-ui.icon name="moon" class="size-[18px]" x-show="! dark" />
                    <x-ui.icon name="sun" class="size-[18px]" x-show="dark" x-cloak />
                </button>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.who.focus()">
                    <button type="button" x-ref="who" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="menu"
                            class="flex cursor-pointer items-center gap-2.5 rounded py-1 pr-1.5 pl-1 hover:bg-card-head">
                        <span class="grid size-9 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground" aria-hidden="true">{{ $initials }}</span>
                        <span class="hidden text-left leading-tight sm:block">
                            <span class="block text-sm font-semibold">{{ $user->name }}</span>
                            <span class="block text-xs text-muted-foreground">{{ $mainRole }}</span>
                        </span>
                        <x-ui.icon name="chevron-down" class="size-4 text-muted-foreground" />
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right role="menu"
                         class="absolute right-0 mt-1.5 w-64 rounded border border-border bg-card py-1.5 shadow-lg">
                        <div class="border-b border-border-soft px-4 pt-1.5 pb-2.5">
                            <p class="truncate text-sm font-semibold">{{ $user->email }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ $roleNames->implode(', ') }}</p>
                        </div>
                        <a role="menuitem" href="{{ route('account') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                            <x-ui.icon name="user-round-cog" class="size-4 text-muted-foreground" /> Account settings
                        </a>
                        <a role="menuitem" href="{{ route('home') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                            <x-ui.icon name="globe" class="size-4 text-muted-foreground" /> Public site
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-border-soft pt-1.5 mt-1.5">
                            @csrf
                            <button role="menuitem" type="submit" class="flex w-full cursor-pointer items-center gap-2.5 px-4 py-2.5 text-[15px] hover:bg-card-head">
                                <x-ui.icon name="log-out" class="size-4 text-muted-foreground" /> Log out
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <div class="mx-auto w-full max-w-[1320px] flex-1 px-[max(16px,2.5vw)] pt-5 pb-12">
                <nav aria-label="Breadcrumb" class="text-sm">
                    <ol class="flex flex-wrap items-center gap-1.5 text-muted-foreground">
                        <li><a href="{{ route('dashboard') }}" class="flex items-center text-muted-foreground hover:text-foreground" aria-label="Overview"><x-ui.icon name="house" class="size-4" /></a></li>
                        @foreach ($crumbs as $text => $href)
                            <li class="flex items-center gap-1.5">
                                <x-ui.icon name="chevron-right" class="size-3.5" />
                                @if ($href && ! $loop->last)
                                    <a href="{{ $href }}" class="text-muted-foreground hover:text-foreground">{{ $text }}</a>
                                @else
                                    <span @if ($loop->last) aria-current="page" class="font-semibold text-foreground" @endif>{{ $text }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <div class="mt-3 mb-6 flex flex-wrap items-end gap-4">
                    <div class="min-w-0 flex-1">
                        <h1 class="text-[clamp(26px,2.4vw,34px)] font-extrabold">{{ $title }}</h1>
                        @if ($lead)
                            <p class="mt-1.5 max-w-3xl text-[16px] text-muted-foreground">{{ $lead }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="flex flex-wrap gap-2.5">{{ $actions }}</div>
                    @endisset
                </div>

                @if (session('status'))
                    <x-ui.alert variant="success" class="mb-6" role="status">{{ session('status') }}</x-ui.alert>
                @endif

                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts::app>
