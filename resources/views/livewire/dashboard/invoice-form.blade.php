<form wire:submit="issue" class="grid max-w-4xl gap-5">
    @if (! setting('invoices.enabled'))
        <x-ui.alert variant="info">{{ __('Invoices are turned off. An admin turns them on in Settings → Invoices once the accountant confirms the format.') }}</x-ui.alert>
    @endif
    @error('invoice') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
    <x-ui.card :title="__('Lines')">
        <div class="grid gap-3">
            @foreach ($lines as $i => $line)
                <div wire:key="ln-{{ $i }}" class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_90px_160px_auto] sm:items-end">
                    <x-ui.field :label="__('Description')" for="ln-{{ $i }}-d" :error="$errors->first('lines.'.$i.'.description')"><x-ui.input id="ln-{{ $i }}-d" wire:model="lines.{{ $i }}.description" maxlength="300" /></x-ui.field>
                    <x-ui.field :label="__('Qty')" for="ln-{{ $i }}-q"><x-ui.input id="ln-{{ $i }}-q" wire:model="lines.{{ $i }}.quantity" inputmode="decimal" /></x-ui.field>
                    <x-ui.field :label="__('Unit price')" for="ln-{{ $i }}-u" :error="$errors->first('lines.'.$i.'.unit')"><x-ui.money-input id="ln-{{ $i }}-u" wire:model="lines.{{ $i }}.unit" :currency="$order->currency ?? setting('formats.currency')" /></x-ui.field>
                    @if (count($lines) > 1) <x-ui.button variant="ghost" size="sm" wire:click="removeLine({{ $i }})" :aria-label="__('Remove line')"><x-ui.icon name="x" /></x-ui.button> @endif
                </div>
            @endforeach
            <div><x-ui.button variant="default" size="sm" wire:click="addLine"><x-ui.icon name="plus" /> {{ __('Add a line') }}</x-ui.button></div>
        </div>
    </x-ui.card>
    <x-ui.card :title="__('Billing')">
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_200px]">
            <x-ui.field :label="__('Bill to: company, address, TIN (optional)')" for="iv-cd" :hint="__('Invoiced to ').$order->client?->name.'.'"><x-ui.textarea id="iv-cd" wire:model="clientDetails" rows="3" maxlength="500" /></x-ui.field>
            <x-ui.field :label="__('Due')" for="iv-due"><x-ui.input id="iv-due" type="date" wire:model="dueOn" /></x-ui.field>
        </div>
        <p class="mt-3 text-sm text-muted-foreground">{{ __(':value at :vat_rate% is added, as set in Settings → Invoices.', ['value' => setting('invoices.vat_label') ?: 'VAT', 'vat_rate' => setting('invoices.vat_rate')]) }}</p>
    </x-ui.card>
    <div><x-ui.button type="submit">{{ __('Issue the invoice') }}</x-ui.button></div>
</form>
