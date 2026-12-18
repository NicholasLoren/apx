<div class="grid gap-5">
    <div class="grid gap-3 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)] sm:items-end">
        <x-ui.search id="sup-q" label="Search suppliers" wire:model.live.debounce.300ms="search" />
        <x-ui.field label="Equipment" for="sup-cat"><x-ui.select id="sup-cat" wire:model.live="category" :options="['' => 'Any equipment'] + $categories" /></x-ui.field>
        <x-ui.field label="District" for="sup-d"><x-ui.select id="sup-d" wire:model.live="district" :options="['' => 'Anywhere'] + $districts" /></x-ui.field>
    </div>
    <p class="text-sm text-muted-foreground">{{ $suppliers->total() }} {{ Str::plural('supplier', $suppliers->total()) }}</p>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($suppliers as $s)
            <div wire:key="sup-{{ $s->id }}" class="grid">
                <x-apx.expert-card :profile="$s" />
                @if ($products[$s->user_id] ?? 0)
                    <p class="mt-1 text-sm text-muted-foreground">{{ $products[$s->user_id] }} {{ Str::plural('product', $products[$s->user_id]) }} on the marketplace</p>
                @endif
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.empty icon="truck" title="No suppliers match">Try another equipment type or district, or browse <a href="{{ route('marketplace.index', ['type' => 'equipment']) }}">equipment listings</a>.</x-ui.empty>
            </div>
        @endforelse
    </div>
    @if ($suppliers->hasPages()) <x-ui.pager :rows="$suppliers" :sizes="false" /> @endif
</div>
