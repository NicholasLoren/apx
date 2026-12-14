@php
    use App\Models\Consultation;

    $hour = now('Africa/Kampala')->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $first = strtok($user->name, ' ');
    $team = $user->isTeamMember();
@endphp

<x-layouts::dashboard :title="$greeting.', '.$first"
    :lead="$team ? 'The work your permissions let you act on. Counts update when you open a page.' : 'Your requests and account in one place.'">

    @if ($team)
        @php
            $cards = array_filter([
                $user->can('consultations.browse') ? ['message-square', 'New consultations', $counts['consultations'] ?? 0, 'Reply within one working day.', route('dashboard.consultations')] : null,
                $user->can('roleRequests.decide') ? ['user-check', 'Role requests', $counts['role-requests'] ?? 0, 'Professionals, companies and listers waiting.', route('dashboard.role-requests')] : null,
                $user->can('invitations.browse') ? ['mail', 'Pending invitations', $counts['invitations'] ?? 0, 'Links expire after 7 days.', route('dashboard.invitations')] : null,
            ]);
        @endphp
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($cards as [$icon, $label, $n, $text, $href])
                <a href="{{ $href }}" class="group rounded border border-border bg-card p-[15px] text-foreground shadow-panel hover:border-ring hover:no-underline">
                    <span class="flex items-center gap-2 text-[15px] font-semibold text-muted-foreground"><x-ui.icon :name="$icon" /> {{ $label }}
                        <x-ui.icon name="arrow-right" class="ml-auto opacity-0 transition-opacity group-hover:opacity-100" /></span>
                    <span class="mt-2 block text-4xl font-extrabold tabular-nums">{{ $n }}</span>
                    <span class="mt-1 block text-sm text-muted-foreground">{{ $text }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <div @class(['mt-6 grid items-start gap-6', 'max-w-3xl' => $team])>
        @if (! $team && $user->grant('consultations.browse'))
            <x-ui.card title="Your consultation requests" flush>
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
                        <p class="font-semibold">No requests yet</p>
                        <p class="mt-1 text-sm text-muted-foreground">Tell us about your site or question and a geologist replies within one working day.</p>
                        <x-ui.button href="{{ route('book') }}" class="mt-4">Book a geologist</x-ui.button>
                    </div>
                @endforelse
            </x-ui.card>
        @endif

        @if ($canAudit)
            <x-ui.card title="Recent activity" flush>
                @if ($activity->isEmpty())
                    <p class="px-[15px] py-8 text-center text-sm text-muted-foreground">Nothing recorded yet. Invitations, role changes and account deletions appear here.</p>
                @endif
                <ol>
                    @foreach ($activity as $entry)
                        <li class="flex items-start gap-3 border-b border-border-soft px-[15px] py-2.5 last:border-0">
                            <div class="min-w-0 flex-1 text-[15px]">
                                <span class="font-semibold">{{ $entry->actor?->name ?? 'System' }}</span>
                                {{ str_replace(['.', '_'], ' ', $entry->action) }}
                                @if ($detail = $entry->meta['email'] ?? $entry->meta['role'] ?? null)
                                    <span class="block truncate text-sm text-muted-foreground">{{ $detail }}</span>
                                @endif
                            </div>
                            <time class="flex-none text-sm text-muted-foreground" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->diffForHumans(short: true) }}</time>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
        @endif
    </div>

    @unless ($team)
        <div class="mt-6 max-w-3xl"><livewire:account.request-role /></div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['Book a geologist', 'Site visits, sampling and reports.', 'pickaxe', route('book')],
                ['Browse the marketplace', 'Ore, tailings, claims and equipment.', 'package', route('marketplace.index')],
                ['Account settings', 'Profile, password, sign-in and your data.', 'user-round-cog', route('account')],
            ] as [$label, $text, $icon, $href])
                <a href="{{ $href }}" class="group flex items-start gap-3 rounded border border-border bg-card p-4 text-foreground shadow-panel hover:border-ring hover:no-underline">
                    <x-ui.icon :name="$icon" class="mt-0.5 size-5 text-link" />
                    <span><span class="block font-semibold group-hover:underline">{{ $label }}</span><span class="text-sm text-muted-foreground">{{ $text }}</span></span>
                </a>
            @endforeach
        </div>
    @endunless
</x-layouts::dashboard>
