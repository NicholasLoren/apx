<div class="grid gap-4">
    <div class="flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach ($tabs as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center gap-1.5 rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }} @if (($counts[$key] ?? null) !== null) <span class="font-mono text-xs">{{ $counts[$key] }}</span> @endif
                </button>
            @endforeach
        </div>
        <x-ui.field :label="__('Kind')" for="so-type" class="w-56">
            <x-ui.select id="so-type" wire:model.live="type" :options="['' => __('Every kind')] + App\Models\ServiceOrder::TYPES" />
        </x-ui.field>
        <div class="w-full max-w-xs"><x-ui.search id="so-search" :label="__('Find an order')" wire:model.live.debounce.300ms="search" /></div>
        <div class="ml-auto flex gap-2">
            <x-ui.button variant="default" :href="route('services.index')"><x-ui.icon name="briefcase" /> {{ __('Services') }}</x-ui.button>
            @can('service-orders.create') <x-ui.button :href="route('dashboard.service-orders.create')"><x-ui.icon name="plus" /> {{ __('New order') }}</x-ui.button> @endcan
        </div>
    </div>

    <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
        @forelse ($rows as $o)
            @php $role = $o->role(auth()->user()); @endphp
            <a href="{{ route('dashboard.service-orders.show', $o) }}" wire:key="so-{{ $o->id }}"
               class="grid gap-x-4 gap-y-1 border-b border-border-soft px-[15px] py-3 text-foreground last:border-0 hover:bg-card-head hover:no-underline sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center">
                <span class="min-w-0">
                    <b class="block truncate">{{ $o->title }}</b>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">
                        <span class="font-mono">{{ $o->reference }}</span> · {{ $o->typeLabel() }} ·
                        @if ($role === 'client') {{ $o->assignee ? __('With ').$o->assignee->name : __('Waiting for the team') }}
                        @elseif ($role === 'assignee') {{ __('For :value', ['value' => $o->client?->name ?? 'a deleted account']) }}
                        @else {{ $o->client?->name ?? 'Deleted account' }} · {{ $o->assignee?->name ?? 'Unassigned' }} @endif
                        · {{ $o->updated_at->apxDate() }}
                    </span>
                </span>
                <span class="font-mono text-sm sm:text-right">
                    {{ $o->priceLabel() ?? '' }} @if ($o->due_on) <span class="font-sans text-muted-foreground">{{ __('due :apx_date', ['apx_date' => $o->due_on->apxDate()]) }}</span> @endif
                </span>
                <x-ui.badge :variant="$o->status->badge()" class="w-fit">{{ $o->status->label() }}</x-ui.badge>
            </a>
        @empty
            <x-ui.empty icon="briefcase" :title="__('No service orders here')">
                @if ($own) {{ __('Orders for packages, experts you hire and work from your consultations show here.') }} @else {{ __('Nothing matches.') }} @endif
            </x-ui.empty>
        @endforelse
    </div>
    @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
</div>
