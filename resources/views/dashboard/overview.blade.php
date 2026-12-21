@php
    $roles = $user->getRoleNames()->map(fn ($r) => App\Enums\Role::tryFrom($r)?->label() ?? $r)->implode(', ');
    $first = strtok($user->name, ' ');
@endphp

<x-layouts::dashboard :title="$team ? $headline : __('Welcome back, ').$first.'.'" :crumbs="[__('Overview') => null]"
    :lead="$team ? __('Signed in as ').$user->name.' ('.$roles.__('). These are the queues your permissions let you act on.') : __('This is the same dashboard the APXTRACT team uses. You see only your own things.')">

    @unless ($team)
        <x-slot:actions>
            @if ($user->grant('consultations.browse')) <x-ui.button href="{{ route('book') }}"><x-ui.icon name="plus" /> {{ __('Book a consultation') }}</x-ui.button> @endif
            @can('listings.create') <x-ui.button href="{{ route('dashboard.listings.create') }}"><x-ui.icon name="plus" /> {{ __('New listing') }}</x-ui.button> @endcan
        </x-slot:actions>
    @endunless

    {{-- FR-112: ask for an identity check after sign-up; the reminder stays until verified --}}
    @if (! $team && App\Support\Identity\Kyc::open() && ! $user->identity_verified_at)
        @php $check = App\Support\Identity\Kyc::latest($user); @endphp
        @if ($check?->status === App\Enums\KycStatus::Pending)
            <x-ui.alert variant="info" class="mb-[18px]" :title="__('Your identity check is being reviewed')">{{ __('We tell you as soon as it is decided, usually within one working day.') }}</x-ui.alert>
        @else
            <div @class(['mb-[18px] flex flex-wrap items-center gap-4 rounded border bg-card px-[18px] py-4 shadow-panel', 'border-link' => ! $user->kyc_skipped_at && ! $check, 'border-border' => $user->kyc_skipped_at || $check])>
                <x-ui.icon name="id-card" class="size-8 flex-none text-link" />
                <div class="min-w-0 flex-1 basis-64">
                    <p class="font-bold">{{ $check ? $check->status->label().__(': please send a new identity check') : __('Verify your identity') }}</p>
                    <p class="text-[15px] text-muted-foreground">
                        {{ $check?->reason ?? 'A selfie, an identity document and a recent proof of address. It takes a few minutes.' }}
                        @if (App\Support\Identity\Kyc::enforced()) {{ __('You need it to publish listings and profiles or take paid work.') }} @endif
                    </p>
                </div>
                <x-ui.button :href="route('dashboard.identity')">{{ __('Verify now') }}</x-ui.button>
            </div>
        @endif
    @endif

    {{-- Queue tiles --}}
    @if ($tiles)
        <div class="mb-[18px] grid gap-3.5 [grid-template-columns:repeat(auto-fit,minmax(min(210px,100%),1fr))]">
            @if ($team)
                @foreach ($tiles as $t)
                    <a href="{{ $t['url'] }}" class="flex flex-col rounded border border-border bg-card px-[15px] py-3.5 text-foreground shadow-panel hover:border-primary hover:no-underline">
                        <span class="flex items-center gap-2 text-sm font-semibold text-muted-foreground"><x-ui.icon :name="$t['icon']" class="size-4 flex-none" /> {{ $t['label'] }}</span>
                        <span class="mt-1.5 mb-0.5 font-mono text-[clamp(32px,3.4vw,42px)] leading-[1.1] font-semibold tabular-nums">{{ $t['count'] }}</span>
                        <span class="text-[13px] text-muted-foreground">
                            @if ($t['oldest'])
                                <b @class(['font-semibold', 'text-destructive' => $t['late'], 'text-foreground' => ! $t['late']])>{{ __('oldest :diff_for_humans', ['diff_for_humans' => $t['oldest']->diffForHumans()]) }}</b>
                                @if ($t['late']) <span class="sr-only">{{ __('(past target)') }}</span> @endif ·
                            @endif
                            {{ $t['target'] }}
                        </span>
                    </a>
                @endforeach
            @else
                @foreach ($tiles as [$label, $n, $note, $href, $icon])
                    <a href="{{ $href }}" class="flex flex-col rounded border border-border bg-card px-[15px] py-3.5 text-foreground shadow-panel hover:border-primary hover:no-underline">
                        <span class="flex items-center gap-2 text-sm font-semibold text-muted-foreground"><x-ui.icon :name="$icon" class="size-4 flex-none" /> {{ $label }}</span>
                        <span class="mt-1.5 mb-0.5 font-mono text-[clamp(32px,3.4vw,42px)] leading-[1.1] font-semibold tabular-nums">{{ $n }}</span>
                        <span class="text-[13px] text-muted-foreground">{{ $note }}</span>
                    </a>
                @endforeach
            @endif
        </div>
    @endif

    <div @class(['grid items-start gap-[18px]', 'xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]' => $team, 'max-w-3xl' => ! $team])>
        @if ($team)
            {{-- Work in and out: grouped columns, one pair per day --}}
            @php
                $max = max(1, ...array_map(fn ($d) => max($d['in'], $d['out']), $flow));
                $step = $max <= 4 ? 1 : (int) ceil($max / 4);
                $top = $step * (int) ceil($max / $step);
                $ticks = range(0, $top, $step);
                $n = count($flow);
            @endphp
            <x-ui.card flush>
                <x-slot:heading>
                    <h2 class="text-base font-bold [font-stretch:100%]">{{ __('Work in and out, last :n days', ['n' => $n]) }}</h2>
                    <span class="ml-auto flex gap-4 text-[13px] text-muted-foreground">
                        <span class="flex items-center gap-1.5"><i class="inline-block size-2.5 rounded-[2px] bg-series-in"></i>{{ __('Arrived') }}</span>
                        <span class="flex items-center gap-1.5"><i class="inline-block size-2.5 rounded-[2px] bg-series-out"></i>{{ __('Resolved') }}</span>
                    </span>
                </x-slot:heading>
                <figure x-data="{ tip: null }" class="m-0 px-[15px] pt-4" @mouseleave="tip = null">
                    <div class="relative ml-7 h-[190px]" role="img" aria-label="{{ __('Items that arrived and were resolved per day over :n days. :flow_summary', ['n' => $n, 'flow_summary' => $flowSummary]) }}">
                        @foreach ($ticks as $t)
                            <span class="absolute inset-x-0 border-t border-border-soft" style="bottom: {{ $t / $top * 100 }}%"></span>
                            <span class="absolute -left-7 w-5 translate-y-1/2 text-right font-mono text-[11px] text-muted-foreground" style="bottom: {{ $t / $top * 100 }}%">{{ $t }}</span>
                        @endforeach
                        <div class="relative grid h-full gap-1.5" style="grid-template-columns: repeat({{ $n }}, minmax(0, 1fr))">
                            @foreach ($flow as $i => $d)
                                <div class="flex h-full items-end justify-center gap-0.5"
                                     @mouseenter="tip = { i: {{ $i }}, label: @js($d['date']->format('D j M')), in: {{ $d['in'] }}, out: {{ $d['out'] }} }">
                                    <i class="block w-full max-w-3 rounded-t bg-series-in" style="height: {{ $d['in'] / $top * 100 }}%"></i>
                                    <i class="block w-full max-w-3 rounded-t bg-series-out" style="height: {{ $d['out'] / $top * 100 }}%"></i>
                                </div>
                            @endforeach
                        </div>
                        <div x-show="tip" x-cloak class="pointer-events-none absolute bottom-full z-10 mb-1 -translate-x-1/2 rounded border border-border bg-card px-2.5 py-1.5 text-[13px] whitespace-nowrap shadow-menu"
                             :style="tip && `left: ${(tip.i + .5) / {{ $n }} * 100}%`">
                            <b class="block" x-text="tip?.label"></b>
                            <span class="flex items-center gap-1.5"><i class="inline-block size-2 rounded-[2px] bg-series-in"></i><span x-text="tip?.in"></span> {{ __('arrived') }}</span>
                            <span class="flex items-center gap-1.5"><i class="inline-block size-2 rounded-[2px] bg-series-out"></i><span x-text="tip?.out"></span> {{ __('resolved') }}</span>
                        </div>
                    </div>
                    <div class="ml-7 grid gap-1.5 pt-1 pb-3 text-center font-mono text-[11px] text-muted-foreground" style="grid-template-columns: repeat({{ $n }}, minmax(0, 1fr))" aria-hidden="true">
                        @foreach ($flow as $i => $d)
                            <span>{{ $loop->last ? __('Today') : (($n - 1 - $i) % 2 ? '' : ($n - 1 - $i).'d') }}</span>
                        @endforeach
                    </div>
                    <details class="border-t border-border-soft py-2 text-sm">
                        <summary class="cursor-pointer text-link">{{ __('Show as a table') }}</summary>
                        <table class="mt-2 w-full text-left text-sm">
                            <thead class="text-muted-foreground"><tr><th class="py-1 font-semibold">{{ __('Day') }}</th><th class="py-1 text-right font-semibold">{{ __('Arrived') }}</th><th class="py-1 text-right font-semibold">{{ __('Resolved') }}</th></tr></thead>
                            <tbody>
                                @foreach (array_reverse($flow) as $d)
                                    <tr class="border-t border-border-soft"><td class="py-1">{{ $d['date']->format('D j M') }}</td><td class="py-1 text-right font-mono">{{ $d['in'] }}</td><td class="py-1 text-right font-mono">{{ $d['out'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                </figure>
                <x-slot:footer><span class="text-[13px] text-muted-foreground">{{ $flowSummary }}</span></x-slot:footer>
            </x-ui.card>
        @endif

        @if (! $team || $canAudit)
            <x-ui.card flush>
                <x-slot:heading>
                    <h2 class="text-base font-bold [font-stretch:100%]">{{ $team ? __('Recent activity') : __('Recent activity on your account') }}</h2>
                    @if ($canAudit) <a href="{{ route('dashboard.audit') }}" class="ml-auto text-sm">{{ __('Audit log') }}</a> @endif
                </x-slot:heading>
                @if ($activity->isEmpty())
                    <p class="px-[15px] py-8 text-center text-sm text-muted-foreground">{{ __('Nothing yet. Approvals, invitations and role changes show up here.') }}</p>
                @else
                    <ol>
                        @foreach ($activity as $entry)
                            @php [$verb, $detail] = $entry->describe(); @endphp
                            <li class="flex gap-2.5 border-b border-border-soft px-[15px] py-2.5 text-sm last:border-0">
                                <span class="min-w-0">
                                    <b class="font-semibold">{{ $entry->actor?->name ?? 'System' }}</b> {{ $verb }}
                                    @if ($detail) <span class="block truncate text-[13px] text-muted-foreground">{{ $detail }}</span> @endif
                                </span>
                                <time class="ml-auto flex-none pl-2 text-[13px] whitespace-nowrap text-muted-foreground" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->diffForHumans(short: true) }}</time>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-ui.card>
        @endif

        @if (! $team && $user->grant('consultations.browse'))
            <x-ui.card :title="__('Your consultation requests')" flush>
                @forelse ($mine as $c)
                    <div class="flex items-start gap-4 border-b border-border-soft px-[15px] py-3 last:border-0">
                        <span class="grid size-9 flex-none place-items-center rounded bg-card-head text-muted-foreground"><x-ui.icon name="message-square" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center gap-2 font-semibold">{{ $c->serviceLabel() }} <x-ui.badge :variant="$c->status->badge()">{{ $c->status->label() }}</x-ui.badge></p>
                            <p class="truncate text-sm text-muted-foreground">{{ $c->details }}</p>
                        </div>
                        <time class="flex-none text-sm text-muted-foreground" datetime="{{ $c->created_at->toIso8601String() }}">{{ $c->created_at->diffForHumans(short: true) }}</time>
                    </div>
                @empty
                    <div class="px-[15px] py-8 text-center">
                        <p class="font-semibold">{{ __('No requests yet') }}</p>
                        <p class="mt-1 text-sm text-muted-foreground">{{ __('Tell us about your site or question and our team replies within one working day.') }}</p>
                    </div>
                @endforelse
            </x-ui.card>
        @endif
    </div>

    @unless ($team)
        <div class="mt-6 max-w-3xl"><livewire:account.request-role /></div>
    @endunless
</x-layouts::dashboard>
