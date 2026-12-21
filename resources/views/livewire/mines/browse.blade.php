<div class="grid gap-5">
    <div class="grid gap-3 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)] sm:items-end">
        <x-ui.search id="mine-q" :label="__('Search mines')" wire:model.live.debounce.300ms="search" />
        <x-ui.field :label="__('Mineral')" for="mine-m"><x-ui.select id="mine-m" wire:model.live="mineral" :options="['' => __('Any mineral')] + $mineralOptions" /></x-ui.field>
        <x-ui.field :label="__('District')" for="mine-d"><x-ui.select id="mine-d" wire:model.live="district" :options="['' => __('Anywhere')] + $districtOptions" /></x-ui.field>
    </div>
    @if ($mines->isEmpty())
        <x-ui.empty icon="pickaxe" :title="__('No mines match')">{{ __('Mines appear here once their owners agree to be listed.') }}</x-ui.empty>
    @else
        <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
            <ul>
                @foreach ($mines as $m)
                    <li wire:key="pm-{{ $m->id }}" class="border-b border-border-soft last:border-0">
                        <a href="{{ route('mines.show', $m) }}" class="grid gap-1 px-[15px] py-3 text-foreground hover:bg-card-head hover:no-underline sm:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-baseline sm:gap-4">
                            <b>{{ $m->name }}</b>
                            <span class="text-sm text-muted-foreground">{{ $m->minerals->pluck('name')->join(', ') }}</span>
                            <span class="text-sm">{{ $m->district?->name }}</span>
                            <span class="text-sm text-muted-foreground">@if ($m->listings_count) {{ $m->listings_count }} {{ Str::plural('listing', $m->listings_count) }} @endif</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        @if ($mines->hasPages()) <x-ui.pager :rows="$mines" :sizes="false" /> @endif
    @endif
</div>
