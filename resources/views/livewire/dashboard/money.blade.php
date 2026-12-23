@php
    $earnedTotals = $earned->groupBy('currency')->map(fn ($g, $cur) => App\Support\Format::money((int) $g->sum('price_minor'), $cur ?: 'USD'))->values()->join(' + ');
@endphp
<div class="grid gap-5 xl:grid-cols-2">
    @if ($payoutsOn)
        {{-- FR-85: where payouts go, and the payouts themselves --}}
        <x-ui.card :title="__('Payouts to you')" flush>
            @forelse ($payouts as $p)
                <div wire:key="po-{{ $p->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 last:border-0">
                    <span class="min-w-0 flex-1"><b class="font-mono">{{ $p->orderReference() }}</b>
                        <span class="text-sm text-muted-foreground">
                            @if ($p->status === 'sent') {{ __('sent :date, bank reference :ref', ['date' => $p->sent_at->apxDate(), 'ref' => $p->sent_reference]) }}
                            @elseif ($p->status === 'cancelled') {{ $p->cancel_reason }}
                            @else {{ __('to be sent by :date', ['date' => $p->due_at?->apxDate()]) }} @endif
                        </span></span>
                    <span class="font-mono">{{ $p->money($p->amount_minor) }}</span>
                    <span class="text-sm text-muted-foreground">{{ $p->statusLabel() }}</span>
                    @if ($p->commission_minor) <span class="basis-full text-[13px] text-muted-foreground">{{ __(':gross less :commission commission', ['gross' => $p->money($p->gross_minor), 'commission' => $p->money($p->commission_minor)]) }}</span> @endif
                </div>
            @empty
                <p class="px-[15px] py-3 text-sm text-muted-foreground">{{ __('None yet. When a buyer pays :app online, the money is paid out to you once the order is complete.', ['app' => config('app.name')]) }}</p>
            @endforelse
        </x-ui.card>

        <x-ui.card :title="__('Where payouts go')">
            @if ($hasBank && ! $editingBank)
                <p class="font-mono text-sm">{{ $bank['account_name'] }} · {{ $bank['bank'] }}@if ($bank['branch']), {{ $bank['branch'] }}@endif · …{{ substr($bank['account_number'], -4) }}</p>
                <x-ui.button size="sm" variant="default" class="mt-3" wire:click="$set('editingBank', true)">{{ __('Change') }}</x-ui.button>
            @else
                @unless ($hasBank) <x-ui.alert variant="info" class="mb-4">{{ __('Add the bank account payouts should go to. It must be in your name or your company\'s. Only you and the people who send payouts can see it.') }}</x-ui.alert> @endunless
                <form wire:submit="saveBank" class="grid gap-3 sm:grid-cols-2" novalidate>
                    <x-ui.field :label="__('Name on the account')" for="bk-name" :error="$errors->first('bank.account_name')"><x-ui.input id="bk-name" wire:model="bank.account_name" maxlength="120" autocomplete="name" /></x-ui.field>
                    <x-ui.field :label="__('Account number')" for="bk-number" :error="$errors->first('bank.account_number')"><x-ui.input id="bk-number" wire:model="bank.account_number" maxlength="40" inputmode="numeric" /></x-ui.field>
                    <x-ui.field :label="__('Bank')" for="bk-bank" :error="$errors->first('bank.bank')"><x-ui.input id="bk-bank" wire:model="bank.bank" maxlength="120" /></x-ui.field>
                    <x-ui.field :label="__('Branch')" for="bk-branch" :hint="__('Optional.')"><x-ui.input id="bk-branch" wire:model="bank.branch" maxlength="120" /></x-ui.field>
                    <x-ui.field :label="__('SWIFT code')" for="bk-swift" :error="$errors->first('bank.swift')" :hint="__('For payments in another currency. Optional.')"><x-ui.input id="bk-swift" wire:model="bank.swift" maxlength="11" class="uppercase" /></x-ui.field>
                    <div class="flex items-end gap-2 sm:col-span-2">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveBank">{{ __('Save bank details') }}</x-ui.button>
                        @if ($hasBank) <x-ui.button variant="ghost" wire:click="$set('editingBank', false)">{{ __('Cancel') }}</x-ui.button> @endif
                    </div>
                </form>
            @endif
        </x-ui.card>
    @endif

    <x-ui.card :title="__('Payments you made')" flush>
        @forelse ($paid as $p)
            <a href="{{ route('dashboard.orders.show', $p->payable) }}" wire:navigate wire:key="pp-{{ $p->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b class="font-mono">{{ $p->payable?->reference }}</b> <span class="text-sm text-muted-foreground">{{ $p->paid_on?->apxDate() }} · {{ $p->methodName() }}</span></span>
                <span class="font-mono">{{ $p->amount() }}</span> <span class="text-sm text-muted-foreground">{{ $p->statusLabel() }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">{{ __('None yet.') }}</p>
        @endforelse
    </x-ui.card>

    <x-ui.card :title="__('Payments to you')" flush>
        @forelse ($received as $p)
            <a href="{{ route('dashboard.orders.show', $p->payable) }}" wire:navigate wire:key="pr-{{ $p->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b class="font-mono">{{ $p->payable?->reference }}</b> <span class="text-sm text-muted-foreground">{{ __('from :value · :value2', ['value' => $p->user?->name ?? 'a deleted account', 'value2' => $p->paid_on?->apxDate()]) }}</span></span>
                <span class="font-mono">{{ $p->amount() }}</span> <span class="text-sm text-muted-foreground">{{ $p->statusLabel() }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">{{ __('None yet.') }}</p>
        @endforelse
    </x-ui.card>

    <x-ui.card :title="__('Your earnings from service orders')" flush>
        @forelse ($earned as $o)
            <a href="{{ route('dashboard.service-orders.show', $o) }}" wire:navigate wire:key="se-{{ $o->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b>{{ $o->title }}</b> <span class="text-sm text-muted-foreground"><span class="font-mono">{{ $o->reference }}</span> {{ __('· approved :value', ['value' => $o->approved_at?->apxDate()]) }}</span></span>
                <span class="font-mono">{{ $o->priceLabel() }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">{{ __('None yet.') }}</p>
        @endforelse
        @if ($earned->isNotEmpty())
            <p class="border-t border-border px-[15px] py-2.5 text-sm">{{ __('Agreed fees on approved work:') }} <b class="font-mono">{{ $earnedTotals }}</b>{{ __('. When the client pays :value, your share is paid out once they approve the work; otherwise the client pays as agreed on the order.', ['value' => config('app.name')]) }}</p>
        @endif
    </x-ui.card>

    <x-ui.card :title="__('Your invoices')" flush>
        @forelse ($invoices as $i)
            <a href="{{ route('dashboard.invoices.show', $i) }}" wire:navigate wire:key="mi-{{ $i->id }}" class="flex flex-wrap gap-x-3 border-b border-border-soft px-[15px] py-2.5 text-foreground last:border-0 hover:bg-card-head hover:no-underline">
                <span class="min-w-0 flex-1"><b class="font-mono">{{ $i->number }}</b> <span class="text-sm text-muted-foreground">{{ $i->issued_on->apxDate() }}</span></span>
                <span class="font-mono">{{ $i->money($i->total_minor) }}</span> <span class="text-sm text-muted-foreground">{{ $i->overdue() ? __('Overdue') : __(App\Models\Invoice::STATUSES[$i->status]) }}</span>
            </a>
        @empty
            <p class="px-[15px] py-3 text-sm text-muted-foreground">{{ __('None yet.') }}</p>
        @endforelse
    </x-ui.card>
</div>
