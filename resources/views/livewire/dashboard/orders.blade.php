<div class="grid gap-4">
    <div class="flex flex-wrap items-end gap-3">
        <div class="flex flex-wrap gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach ($tabs as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center gap-1.5 rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }} @isset($counts[$key]) <span class="font-mono text-xs">{{ $counts[$key] }}</span> @endisset
                </button>
            @endforeach
        </div>
        <x-ui.field :label="__('Side')" for="o-side" class="w-56">
            <x-ui.select id="o-side" wire:model.live="side" :options="['' => $own ? 'Buying and selling' : 'All', 'buying' => __('I am buying'), 'selling' => __('I am selling')]" />
        </x-ui.field>
        <div class="w-full max-w-xs"><x-ui.search id="o-search" :label="__('Find an order')" wire:model.live.debounce.300ms="search" /></div>
        <x-ui.button variant="default" class="ml-auto" :href="route('exchange.index')"><x-ui.icon name="arrow-left-right" /> {{ __('Browse the exchange') }}</x-ui.button>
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
                        @if ($unread[$o->id] ?? 0) <x-ui.badge variant="primary">{{ __(':value new', ['value' => $unread[$o->id]]) }}</x-ui.badge> @endif
                    </span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">
                        <span class="font-mono">{{ $o->reference }}</span> ·
                        @if ($role) {{ $role === 'buyer' ? __('Buying from') : __('Selling to') }} {{ $other?->name ?? 'a deleted account' }}
                        @else {{ __(':value buys from :value2', ['value' => $o->buyer?->name ?? 'Deleted account', 'value2' => $o->seller?->name ?? 'a deleted account']) }} @endif
                        · {{ $o->updated_at->apxDate() }}
                    </span>
                </span>
                <span class="font-mono text-sm sm:text-right">
                    @if ($o->total_minor !== null) {{ $o->quantityLabel() }} · {{ $o->money($o->total_minor) }} @else <span class="font-sans text-muted-foreground">{{ __('Terms not agreed yet') }}</span> @endif
                </span>
                <x-ui.badge :variant="$o->status->badge()" class="w-fit">{{ $o->status->label() }}</x-ui.badge>
            </a>
        @empty
            <x-ui.empty icon="clipboard-list" :title="__('No orders here')">
                @if ($own) {{ __('Orders you place on an offer, or that buyers place on yours, show here with their chat.') }} @else {{ __('Nothing matches.') }} @endif
            </x-ui.empty>
        @endforelse
    </div>
    @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
</div>
