<div class="grid gap-4">
    <div class="flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="Show">
            @foreach ($tabs as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center gap-1.5 rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }} @isset($counts[$key]) <span class="font-mono text-xs">{{ $counts[$key] }}</span> @endisset
                </button>
            @endforeach
        </div>
        <x-ui.field label="Side" for="o-side" class="w-56">
            <x-ui.select id="o-side" wire:model.live="side" :options="['' => $own ? 'Buying and selling' : 'All', 'buying' => 'I am buying', 'selling' => 'I am selling']" />
        </x-ui.field>
        <div class="w-full max-w-xs"><x-ui.search id="o-search" label="Find an order" wire:model.live.debounce.300ms="search" /></div>
        <x-ui.button variant="default" class="ml-auto" :href="route('exchange.index')"><x-ui.icon name="arrow-left-right" /> Browse the exchange</x-ui.button>
    </div>

    <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
        @forelse ($rows as $o)
            @php
                $me = auth()->user();
                $role = $o->role($me);
                $other = $role === 'buyer' ? $o->seller : ($role === 'seller' ? $o->buyer : null);
            @endphp
            <a href="{{ route('dashboard.orders.show', $o) }}" wire:key="o-{{ $o->id }}"
               class="grid gap-x-4 gap-y-1 border-b border-border-soft px-[15px] py-3 text-foreground last:border-0 hover:bg-card-head hover:no-underline sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center">
                <span class="min-w-0">
                    <span class="flex flex-wrap items-center gap-2">
                        <b class="truncate">{{ $o->title }}</b>
                        @if ($unread[$o->id] ?? 0) <x-ui.badge variant="primary">{{ $unread[$o->id] }} new</x-ui.badge> @endif
                    </span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">
                        <span class="font-mono">{{ $o->reference }}</span> ·
                        @if ($role) {{ $role === 'buyer' ? 'Buying from' : 'Selling to' }} {{ $other?->name ?? 'a deleted account' }}
                        @else {{ $o->buyer?->name ?? 'Deleted account' }} buys from {{ $o->seller?->name ?? 'a deleted account' }} @endif
                        · {{ $o->updated_at->apxDate() }}
                    </span>
                </span>
                <span class="font-mono text-sm sm:text-right">
                    @if ($o->total_minor !== null) {{ $o->quantityLabel() }} · {{ $o->money($o->total_minor) }} @else <span class="font-sans text-muted-foreground">Terms not agreed yet</span> @endif
                </span>
                <x-ui.badge :variant="$o->status->badge()" class="w-fit">{{ $o->status->label() }}</x-ui.badge>
            </a>
        @empty
            <x-ui.empty icon="clipboard-list" title="No orders here">
                @if ($own) Orders you place on an offer, or that buyers place on yours, show here with their chat. @else Nothing matches. @endif
            </x-ui.empty>
        @endforelse
    </div>
    @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
</div>
