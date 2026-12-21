<div class="grid gap-5">
    <div class="grid gap-3 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)] sm:items-end">
        <x-ui.search id="sup-q" :label="__('Search suppliers')" wire:model.live.debounce.300ms="search" />
        <x-ui.field :label="__('Equipment')" for="sup-cat"><x-ui.select id="sup-cat" wire:model.live="category" :options="['' => __('Any equipment')] + $categories" /></x-ui.field>
        <x-ui.field :label="__('District')" for="sup-d"><x-ui.select id="sup-d" wire:model.live="district" :options="['' => __('Anywhere')] + $districts" /></x-ui.field>
    </div>
    <p class="text-sm text-muted-foreground">{{ $suppliers->total() }} {{ Str::plural('supplier', $suppliers->total()) }}</p>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($suppliers as $s)
            <div wire:key="sup-{{ $s->id }}" class="grid">
                <x-apx.expert-card :profile="$s" />
                @if ($products[$s->user_id] ?? 0)
                    <p class="mt-1 text-sm text-muted-foreground">{{ __(':value :value2 on the marketplace', ['value' => $products[$s->user_id], 'value2' => Str::plural('product', $products[$s->user_id])]) }}</p>
                @endif
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.empty icon="truck" :title="__('No suppliers match')">{{ __('Try another equipment type or district, or browse') }} <a href="{{ route('marketplace.index', ['type' => 'equipment']) }}">{{ __('equipment listings') }}</a>.</x-ui.empty>
            </div>
        @endforelse
    </div>
    @if ($suppliers->hasPages()) <x-ui.pager :rows="$suppliers" :sizes="false" /> @endif
</div>
