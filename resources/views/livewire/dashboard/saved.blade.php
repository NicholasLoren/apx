<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Saved offers" flush>
        @forelse ($offers as $l)
            <div wire:key="so-{{ $l->id }}" class="flex flex-wrap items-center gap-3 border-b border-border-soft px-[15px] py-2.5 last:border-0">
                <span class="min-w-0 flex-1">
                    @if ($l->isPublic()) <a href="{{ route('marketplace.show', $l->slug) }}" class="font-semibold">{{ $l->title }}</a> @else <b>{{ $l->title }}</b> <span class="text-sm text-muted-foreground">(no longer live)</span> @endif
                    <span class="block text-sm text-muted-foreground">{{ $l->type?->name }} · {{ $l->district?->name }} · <span class="font-mono">{{ $l->priceLabel() }}</span></span>
                </span>
                <x-ui.button size="sm" variant="ghost" wire:click="unsave({{ $l->id }})">Remove</x-ui.button>
            </div>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">Save an offer from its page to keep it here and hear when it gets cheaper.</p>
        @endforelse
    </x-ui.card>
    <x-ui.card title="Sellers you follow" flush>
        @forelse ($sellers as $s)
            <div wire:key="fs-{{ $s->id }}" class="flex items-center gap-3 border-b border-border-soft px-[15px] py-2.5 last:border-0">
                <span class="min-w-0 flex-1"><b>{{ $s->name }}</b> <span class="text-sm text-muted-foreground">{{ $s->live_count }} live {{ Str::plural('offer', $s->live_count) }}</span></span>
                <x-ui.button size="sm" variant="ghost" wire:click="unfollow({{ $s->id }})">Unfollow</x-ui.button>
            </div>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">Follow a seller from one of their offers to hear about their new ones.</p>
        @endforelse
    </x-ui.card>
</div>
