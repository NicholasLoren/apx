<div class="grid gap-4">
    <div class="flex flex-wrap items-end gap-3">
        <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['open' => 'To resolve', 'resolved' => 'Resolved'] as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
            @endforeach
        </div>
        @if ($show === 'open')
            <x-ui.field :label="__('Difference')" for="rc-issue" class="w-80"><x-ui.select id="rc-issue" wire:model.live="issue" :options="['' => __('Every kind')] + App\Support\Finance\Reconciliation::ISSUES" /></x-ui.field>
        @endif
    </div>

    <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
        @if ($show === 'open')
            @forelse ($rows as $r)
                @php $key = $r['subject']->getMorphClass().'#'.$r['subject']->getKey().'#'.$r['issue']; @endphp
                <div wire:key="rc-{{ md5($key) }}" class="border-b border-border-soft px-[15px] py-3 last:border-0">
                    <div class="grid gap-1 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center sm:gap-4">
                        <span class="min-w-0"><b>{{ $r['label'] }}</b>
                            <span class="mt-0.5 block text-[13px] text-muted-foreground"><a href="{{ $r['url'] }}" wire:navigate class="font-mono">{{ $r['ref'] }}</a> {{ __('· :value · since :value2', ['value' => $r['who'], 'value2' => $r['since']?->apxDate()]) }}</span></span>
                        <span class="font-mono text-sm sm:text-right">{{ $r['amount'] }}</span>
                        @if ($resolving !== $key) <x-ui.button size="sm" variant="default" wire:click="open('{{ $key }}')">{{ __('Resolve') }}</x-ui.button> @endif
                    </div>
                    @if ($resolving === $key)
                        <form wire:submit="resolve" class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                            <x-ui.field :label="__('What you found or did')" for="rc-note" :error="$errors->first('note')"><x-ui.input id="rc-note" wire:model="note" maxlength="1000" /></x-ui.field>
                            <x-ui.button type="submit" size="sm">{{ __('Mark resolved') }}</x-ui.button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('Nothing to resolve. Everything adds up.') }}</p>
            @endforelse
        @else
            @forelse ($resolved as $r)
                <div wire:key="rs-{{ $r->id }}" class="border-b border-border-soft px-[15px] py-3 text-[15px] last:border-0">
                    <b>{{ __(App\Support\Finance\Reconciliation::ISSUES[$r->issue] ?? $r->issue) }}</b>
                    <span class="block text-[13px] text-muted-foreground">{{ $r->resolver?->name ?? 'Someone' }} · {{ $r->created_at->apxDate() }}</span>
                    <p class="mt-1">{{ $r->note }}</p>
                </div>
            @empty
                <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('Nothing resolved yet.') }}</p>
            @endforelse
        @endif
    </div>
    <p class="text-sm text-muted-foreground">{{ __('The list covers payments people report on exchange orders, our invoices, refunds decided in disputes, Pesapal payments that could not be applied or were reversed, payouts not sent in time, money held for refunded orders, and commission that could not be invoiced.') }}</p>
</div>
