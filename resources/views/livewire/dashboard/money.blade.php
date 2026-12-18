@php
    $earnedTotals = $earned->groupBy('currency')->map(fn ($g, $cur) => App\Support\Format::money((int) $g->sum('price_minor'), $cur ?: 'USD'))->values()->join(' + ');
@endphp
<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Payments you made" flush>
        @forelse ($paid as $p)
            <a href="{{ route('dashboard.orders.show', $p->payable) }}" wire:navigate wire:key="pp-{{ $p->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b class="font-mono">{{ $p->payable?->reference }}</b> <span class="text-sm text-muted-foreground">{{ $p->paid_on?->apxDate() }} · {{ $p->methodName() }}</span></span>
                <span class="font-mono">{{ $p->amount() }}</span> <span class="text-sm text-muted-foreground">{{ $p->statusLabel() }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">None yet.</p>
        @endforelse
    </x-ui.card>

    <x-ui.card title="Payments to you" flush>
        @forelse ($received as $p)
            <a href="{{ route('dashboard.orders.show', $p->payable) }}" wire:navigate wire:key="pr-{{ $p->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b class="font-mono">{{ $p->payable?->reference }}</b> <span class="text-sm text-muted-foreground">from {{ $p->user?->name ?? 'a deleted account' }} · {{ $p->paid_on?->apxDate() }}</span></span>
                <span class="font-mono">{{ $p->amount() }}</span> <span class="text-sm text-muted-foreground">{{ $p->statusLabel() }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">None yet.</p>
        @endforelse
    </x-ui.card>

    <x-ui.card title="Your earnings from service orders" flush>
        @forelse ($earned as $o)
            <a href="{{ route('dashboard.service-orders.show', $o) }}" wire:navigate wire:key="se-{{ $o->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b>{{ $o->title }}</b> <span class="text-sm text-muted-foreground"><span class="font-mono">{{ $o->reference }}</span> · approved {{ $o->approved_at?->apxDate() }}</span></span>
                <span class="font-mono">{{ $o->priceLabel() }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">None yet.</p>
        @endforelse
        @if ($earned->isNotEmpty())
            <p class="border-t border-border px-[15px] py-2.5 text-sm">Agreed fees on approved work: <b class="font-mono">{{ $earnedTotals }}</b>. Payouts through {{ config('app.name') }} start once our payment partner is in place; until then the client pays as agreed on the order.</p>
        @endif
    </x-ui.card>

    <x-ui.card title="Your invoices" flush>
        @forelse ($invoices as $i)
            <a href="{{ route('dashboard.invoices.show', $i) }}" wire:navigate wire:key="mi-{{ $i->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b class="font-mono">{{ $i->number }}</b> <span class="text-sm text-muted-foreground">{{ $i->issued_on->apxDate() }}</span></span>
                <span class="font-mono">{{ $i->money($i->total_minor) }}</span> <span class="text-sm text-muted-foreground">{{ $i->overdue() ? 'Overdue' : App\Models\Invoice::STATUSES[$i->status] }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">None yet.</p>
        @endforelse
    </x-ui.card>
</div>
