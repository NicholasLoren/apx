{{--
    APX · Dashboard layout (D-11): one dashboard for every signed-in user.
    Dark side menu that follows permissions (App\Support\Dashboard\Menu), a top
    bar with the account menu, then breadcrumbs, the page heading and content.
    The menu can shrink to icons on desktop (remembered) and slides in on phones.

    <x-layouts::dashboard title="Invitations" lead="…" :crumbs="[__('People') => null, __('Invitations') => null]">
    Record pages pass :heading="false": x-ui.record draws their heading.
--}}
@props(['title', 'lead' => null, 'crumbs' => [], 'heading' => true])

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
    <div x-data="dashboardShell" @keydown.window.ctrl.b.prevent="toggleRail()" class="min-h-dvh lg:grid lg:grid-cols-[var(--side)_minmax(0,1fr)]" style="--side: 248px" :style="{ '--side': rail ? '64px' : '248px' }">
        {{-- Side menu --}}
        <div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-black/50 lg:hidden" @click="drawer = false"></div>
        <aside id="dash-menu" aria-label="{{ __('Dashboard menu') }}"
               class="fixed inset-y-0 left-0 z-50 flex w-[272px] -translate-x-full flex-col bg-bar text-bar-foreground transition-transform duration-200 lg:sticky lg:top-0 lg:h-dvh lg:w-auto lg:translate-x-0"
               :class="drawer && 'translate-x-0'" @keydown.escape="drawer = false">
            <div class="flex h-14 flex-none items-center gap-2 border-b border-white/10 px-5" :class="rail && 'lg:justify-center lg:px-0'">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-lg font-extrabold tracking-[0.02em] text-white [font-stretch:125%] hover:no-underline">
                    <x-apx.brand mark="size-6 flex-none" on-dark x-bind:class="rail && 'lg:sr-only'" />
                </a>
                <span class="flex-1"></span>
                <button type="button" class="grid size-9 cursor-pointer place-items-center rounded text-zinc-300 hover:bg-white/10 lg:hidden" @click="drawer = false" aria-label="{{ __('Close menu') }}">
                    <x-ui.icon name="x" class="size-5" />
                </button>
            </div>

            <nav class="apx-hover-scrollbar min-h-0 flex-1 overflow-y-auto py-3">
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
                                        <span class="flex min-h-11 cursor-default items-center gap-3 px-5 text-[15px] text-zinc-400" title="{{ $item['label'] }}{{ __(': comes in') }} {{ $item['phase'] }}"
                                              :class="rail && 'lg:justify-center lg:px-0'">
                                            <x-ui.icon :name="$item['icon']" class="size-[18px] flex-none opacity-60" />
                                            <span class="truncate" :class="rail && 'lg:sr-only'">{{ $item['label'] }}</span>
                                            <span class="ml-auto rounded-sm border border-white/15 px-1.5 font-mono text-[11px] text-zinc-400" :class="rail && 'lg:hidden'">{{ $item['phase'] }}</span>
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
                        :class="rail && 'justify-center px-0'" :aria-pressed="rail.toString()" aria-label="{{ __('Shrink menu to icons') }}">
                    <x-ui.icon name="panel-left-close" class="size-[18px]" x-show="! rail" />
                    <x-ui.icon name="panel-left-open" class="size-[18px]" x-show="rail" x-cloak />
                    <span x-show="! rail">{{ __('Collapse') }}</span>
                </button>
            </div>
        </aside>

        {{-- Page --}}
        <div class="flex min-w-0 flex-col">
            <header class="sticky top-0 z-30 flex h-14 flex-none items-center gap-3 border-b border-border bg-card px-[max(16px,2vw)]">
                <button type="button" class="-ml-2 grid size-11 cursor-pointer place-items-center rounded hover:bg-card-head lg:hidden" @click="drawer = true"
                        aria-controls="dash-menu" :aria-expanded="drawer.toString()" aria-label="{{ __('Open menu') }}">
                    <x-ui.icon name="menu" class="size-5" />
                </button>
                <button type="button" @click="$dispatch('palette')" aria-keyshortcuts="Control+K"
                        class="flex h-[38px] cursor-pointer items-center gap-2 rounded border border-border bg-background px-2.5 text-muted-foreground hover:border-ring sm:w-[min(340px,40vw)]">
                    <x-ui.icon name="search" class="size-[18px] flex-none" />
                    <span class="hidden text-[15px] sm:inline">{{ __('Search or jump to…') }}</span>
                    <kbd class="ml-auto hidden rounded-sm border border-border bg-card px-1.5 font-mono text-xs sm:inline">Ctrl K</kbd>
                    <span class="sr-only sm:hidden">{{ __('Search or jump to') }}</span>
                </button>
                <span class="flex-1"></span>
                @php
                    $bell = collect($menu)->flatMap(fn ($s) => $s['items'])->filter(fn ($i) => $i['hot'] && $i['count']);
                    // The person's own unread notifications (enquiries, moderation decisions, exports).
                    $unreadCount = auth()->user()->unreadNotifications()->count();
                    $unread = $unreadCount ? auth()->user()->unreadNotifications()->limit(5)->get() : collect();
                    $waiting = $bell->sum('count') + $unreadCount;
                @endphp
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.bell.focus()">
                    <button type="button" x-ref="bell" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="menu"
                            aria-label="{{ __('Notifications:value', ['value' => $waiting ? ': '.$waiting.' waiting' : '']) }}"
                            class="relative grid size-10 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card-head hover:text-foreground">
                        <x-ui.icon name="bell" class="size-[18px]" />
                        @if ($waiting)
                            <span class="absolute top-1 right-1 isolate min-w-[17px] rounded-full bg-destructive px-1 font-mono text-[11px] leading-[17px] font-semibold text-fill-foreground" aria-hidden="true">
                                <span class="absolute inset-0 -z-10 animate-ping-soft rounded-full bg-destructive"></span>{{ $waiting }}
                            </span>
                        @endif
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right role="menu"
                         class="absolute right-0 mt-1.5 w-80 max-w-[calc(100vw-24px)] rounded border border-border bg-card py-1.5 shadow-lg">
                        <p class="border-b border-border-soft px-4 pt-1 pb-2 text-xs font-semibold text-muted-foreground">{{ __('Notifications') }}</p>
                        @foreach ($unread as $n)
                            <a role="menuitem" href="{{ route('dashboard.notifications.open', $n->id) }}" class="flex items-start gap-2.5 px-4 py-2.5 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                                <x-ui.icon :name="$n->data['icon'] ?? 'bell'" class="mt-1 size-4 flex-none text-muted-foreground" />
                                <span class="min-w-0">
                                    <span class="block font-semibold">{{ $n->data['title'] ?? 'Notification' }}</span>
                                    @if ($n->data['body'] ?? null) <span class="block truncate text-sm text-muted-foreground">{{ $n->data['body'] }}</span> @endif
                                    <span class="block text-[13px] text-muted-foreground">{{ $n->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        @endforeach
                        @if ($unread->isNotEmpty() && $bell->isNotEmpty()) <hr class="my-1.5 border-border-soft"> @endif
                        @forelse ($bell as $item)
                            <a role="menuitem" href="{{ $item['key'] === 'consultations' ? route('dashboard.consultations', ['status' => 'new']) : $item['url'] }}" class="flex items-center gap-2.5 px-4 py-2.5 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                                <x-ui.icon :name="$item['icon']" class="size-4 text-muted-foreground" />
                                <span><b class="font-mono font-semibold">{{ $item['count'] }}</b> {{ ['consultations' => 'new consultations', 'moderation' => 'listings to review', 'role-requests' => 'role requests waiting'][$item['key']] ?? mb_strtolower($item['label']) }}</span>
                            </a>
                        @empty
                            @if ($unread->isEmpty()) <p class="px-4 py-3 text-sm text-muted-foreground">{{ __('Nothing needs you right now.') }}</p> @endif
                        @endforelse
                        <a role="menuitem" href="{{ route('dashboard.notifications') }}" class="mt-1.5 flex items-center justify-between gap-2 border-t border-border-soft px-4 pt-2.5 pb-1.5 text-sm font-semibold hover:no-underline">
                            {{ __('All notifications') }} @if ($unreadCount > $unread->count()) <span class="font-mono text-muted-foreground">{{ __(':unread_count unread', ['unread_count' => $unreadCount]) }}</span> @endif
                        </a>
                    </div>
                </div>
                <x-ui.help-link icon-only />
                <button type="button" x-data="themeToggle" @click="toggle($event)" class="grid size-10 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card-head hover:text-foreground"
                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'" aria-label="{{ __('Switch colour theme') }}">
                    <x-ui.icon name="moon" class="size-[18px]" x-show="! dark" />
                    <x-ui.icon name="sun" class="size-[18px]" x-show="dark" x-cloak />
                </button>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.who.focus()">
                    <button type="button" x-ref="who" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="menu"
                            class="flex cursor-pointer items-center gap-2.5 rounded py-1 pr-1.5 pl-1 hover:bg-card-head">
                        <x-ui.avatar :user="$user" class="size-9 text-sm" />
                        <span class="sr-only text-left leading-tight sm:not-sr-only sm:block">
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
                            <x-ui.icon name="user-round-cog" class="size-4 text-muted-foreground" /> {{ __('Account settings') }}
                        </a>
                        <a role="menuitem" href="{{ route('dashboard.exports') }}" wire:navigate class="flex items-center gap-2.5 px-4 py-2.5 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                            <x-ui.icon name="download" class="size-4 text-muted-foreground" /> {{ __('My exports') }}
                        </a>
                        <a role="menuitem" href="{{ route('home') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-[15px] text-foreground hover:bg-card-head hover:no-underline">
                            <x-ui.icon name="globe" class="size-4 text-muted-foreground" /> {{ __('Public site') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-border-soft pt-1.5 mt-1.5">
                            @csrf
                            <button role="menuitem" type="submit" class="flex w-full cursor-pointer items-center gap-2.5 px-4 py-2.5 text-[15px] hover:bg-card-head">
                                <x-ui.icon name="log-out" class="size-4 text-muted-foreground" /> {{ __('Log out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <div class="w-full flex-1 px-[max(16px,2vw)] pt-[18px] pb-16" data-dash-content>
                @php
                    $groups = collect($menu)->filter(fn ($s) => $s['group'])->mapWithKeys(fn ($s) => [$s['group'] => array_values(array_filter($s['items'], fn ($i) => $i['url']))]);
                    $back = collect($crumbs)->slice(0, -1)->filter()->keys()->last();
                    $backUrl = $back ? $crumbs[$back] : route('dashboard');
                @endphp
                <nav aria-label="{{ __('Breadcrumb') }}" class="flex min-h-8 items-center text-sm">
                    @if (! request()->routeIs('dashboard'))
                        <a href="{{ $backUrl }}" class="-ml-1.5 flex h-8 items-center gap-1.5 rounded px-1.5 text-muted-foreground hover:bg-card-head hover:text-foreground hover:no-underline sm:hidden">
                            <x-ui.icon name="arrow-left" class="size-4" /> {{ $back ?? __('Overview') }}
                        </a>
                    @endif
                    <ol @class(['flex-wrap items-center gap-0.5 text-muted-foreground', 'hidden sm:flex' => ! request()->routeIs('dashboard'), 'flex' => request()->routeIs('dashboard')])>
                        <li><a href="{{ route('dashboard') }}" class="-ml-1.5 flex h-8 items-center rounded px-1.5 text-muted-foreground hover:bg-card-head hover:text-foreground" aria-label="{{ __('Overview') }}" title="{{ __('Overview') }}"><x-ui.icon name="house" class="size-4" /></a></li>
                        @foreach ($crumbs as $text => $href)
                            <li class="flex items-center gap-0.5">
                                <x-ui.icon name="chevron-right" class="mx-0.5 size-3.5 opacity-70" />
                                @if ($loop->last)
                                    <span aria-current="page" class="max-w-[32ch] truncate px-1.5 font-semibold text-foreground">{{ $text }}</span>
                                @elseif ($href)
                                    <a href="{{ $href }}" class="flex h-8 items-center rounded px-1.5 text-muted-foreground hover:bg-card-head hover:text-foreground hover:no-underline">{{ $text }}</a>
                                @else
                                    <span class="px-1.5">{{ $text }}</span>
                                @endif
                                @if (! $loop->last && count($groups[$text] ?? []) > 1)
                                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                                        <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-haspopup="menu" aria-label="{{ __('Other pages in :text', ['text' => $text]) }}" title="{{ __('Other pages in :text', ['text' => $text]) }}"
                                                class="grid h-8 w-6 cursor-pointer place-items-center rounded hover:bg-card-head hover:text-foreground">
                                            <x-ui.icon name="chevron-down" class="size-3.5" />
                                        </button>
                                        <div x-show="open" x-cloak x-transition.origin.top.left role="menu" class="absolute left-0 z-20 mt-1 w-60 rounded border border-border bg-card py-1.5 shadow-lg">
                                            <p class="px-4 pt-1 pb-1.5 text-xs font-semibold text-muted-foreground">{{ $text }}</p>
                                            @foreach ($groups[$text] as $sib)
                                                <a role="menuitem" href="{{ $sib['url'] }}" @if ($sib['active']) aria-current="page" @endif
                                                   class="flex items-center gap-2.5 px-4 py-2 text-[15px] text-foreground hover:bg-card-head hover:no-underline aria-[current=page]:font-semibold">
                                                    <x-ui.icon :name="$sib['icon']" class="size-4 text-muted-foreground" /> {{ $sib['label'] }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>

                @if ($heading)
                <div class="mt-2 mb-4 flex flex-wrap items-end gap-x-4 gap-y-3">
                    <div class="min-w-0 flex-1">
                        <h1 class="text-[clamp(22px,2.3vw,28px)] font-extrabold">{{ $title }}</h1>
                        @if ($lead)
                            <p class="mt-1.5 max-w-[76ch] text-[15px] text-muted-foreground">{{ $lead }}</p>
                        @endif
                        @if ($helpSlug = App\Support\Content\Help::slugFor(request()->route()?->getName()))
                            <x-ui.help-link :slug="$helpSlug" class="mt-1.5" />
                        @endif
                    </div>
                    @isset($actions)
                        <div class="ml-auto flex flex-wrap gap-2">{{ $actions }}</div>
                    @endisset
                </div>
                @else
                    <div class="mt-2"></div>
                @endif

                @if (session('status'))
                    <x-ui.alert variant="success" class="mb-6" role="status">{{ session('status') }}</x-ui.alert>
                @endif

                {{ $slot }}
            </div>
        </div>
    </div>
    <livewire:dashboard.palette />
    <x-ui.context-menu />
    <x-ui.toast />
</x-layouts::app>
