<div class="grid gap-4">
    <div class="flex flex-wrap items-end gap-3">
        <x-ui.field :label="__('Status')" for="inv-st" class="w-56"><x-ui.select id="inv-st" wire:model.live="status" :options="['' => __('Any status')] + App\Models\Invoice::STATUSES" /></x-ui.field>
        <div class="w-full max-w-xs"><x-ui.search id="inv-q" :label="__('Find an invoice')" wire:model.live.debounce.300ms="search" /></div>
    </div>
    <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
        @forelse ($rows as $i)
            <a href="{{ route('dashboard.invoices.show', $i) }}" wire:navigate wire:key="inv-{{ $i->id }}"
               class="grid gap-1 border-b border-border-soft px-[15px] py-3 text-foreground last:border-0 hover:bg-card-head hover:no-underline sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center sm:gap-4">
                <span class="min-w-0"><b class="font-mono">{{ $i->number }}</b>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">@if ($all){{ $i->client_name }} · @endif{{ __(':value · issued :apx_date', ['value' => $i->order?->reference, 'apx_date' => $i->issued_on->apxDate()]) }}</span></span>
                <span class="font-mono sm:text-right">{{ $i->money($i->total_minor) }}</span>
                <x-ui.badge :variant="['paid' => 'success', 'void' => 'outline', 'issued' => $i->overdue() ? 'danger' : 'primary'][$i->status]" class="w-fit">{{ $i->overdue() ? __('Overdue') : __(App\Models\Invoice::STATUSES[$i->status]) }}</x-ui.badge>
            </a>
        @empty
            <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('No invoices.') }}</p>
        @endforelse
    </div>
    @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" /> @endif
</div>
