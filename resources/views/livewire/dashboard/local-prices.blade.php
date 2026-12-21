{{-- Local buying prices for one mineral (FR-35), inside Dashboard → Prices. --}}
@php($err = fn (string $f) => $errors->first('form.'.$f))
<div class="grid min-w-0 grid-cols-1 gap-4">
    @if ($can['create'] || ($editing && $can['update']))
        <x-ui.card :title="$editing ? __('Correct a local price') : __('Record a local buying price')"
                   :description="__('What a buyer in Uganda paid. Shown on the atlas page as a local buying price, apart from the global price; it never changes the global price or its chart.')">
            <form wire:submit="save" class="grid gap-5" novalidate>
                <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,120px)_minmax(0,1fr)]">
                    <x-ui.field :label="__('Price paid')" for="lp-amount" :error="$err('amount')">
                        <x-ui.money-input id="lp-amount" :currency="$form['currency']" wire:model="form.amount" :invalid="(bool) $err('amount')" aria-describedby="lp-amount-error" />
                    </x-ui.field>
                    <x-ui.field :label="__('Currency')" for="lp-currency" :error="$err('currency')">
                        <x-ui.select id="lp-currency" wire:model.live="form.currency" :options="$currencies" :invalid="(bool) $err('currency')" />
                    </x-ui.field>
                    <x-ui.field :label="__('Unit')" for="lp-unit" :error="$err('unit')">
                        <x-ui.select id="lp-unit" wire:model="form.unit" :options="$units" :invalid="(bool) $err('unit')" />
                    </x-ui.field>
                </div>
                <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,180px)]">
                    <x-ui.field :label="__('District')" for="lp-district" :error="$err('district')">
                        <x-ui.select id="lp-district" wire:model="form.district" :placeholder="__('Choose a district')" :options="$districts" :invalid="(bool) $err('district')" aria-describedby="lp-district-error" />
                    </x-ui.field>
                    <x-ui.field :label="__('Place')" for="lp-place" :error="$err('place')" :hint="__('Optional: the town, market or buying centre.')">
                        <x-ui.input id="lp-place" wire:model="form.place" maxlength="120" :invalid="(bool) $err('place')" aria-describedby="lp-place-hint lp-place-error" />
                    </x-ui.field>
                    <x-ui.field :label="__('Date')" for="lp-date" :error="$err('recorded_on')" :hint="__('The day it was paid.')">
                        <x-ui.input id="lp-date" type="date" wire:model="form.recorded_on" :max="$today" :invalid="(bool) $err('recorded_on')" aria-describedby="lp-date-hint lp-date-error" />
                    </x-ui.field>
                </div>
                <x-ui.field :label="__('Source')" for="lp-source" :error="$err('source')" :hint="__('Who reported it, for example a buyer survey or a named dealer. Shown on the site.')">
                    <x-ui.input id="lp-source" wire:model="form.source" maxlength="255" :invalid="(bool) $err('source')" aria-describedby="lp-source-hint lp-source-error" />
                </x-ui.field>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $editing ? __('Save correction') : __('Record local price') }}</x-ui.button>
                    @if ($editing) <x-ui.button variant="ghost" wire:click="cancelEdit">{{ __('Cancel') }}</x-ui.button> @endif
                </div>
            </form>
        </x-ui.card>
    @endif

    <x-ui.card :title="__('Local buying prices')">
        @if ($entries->isEmpty())
            <p class="text-muted-foreground">{{ __('No local prices for :value yet.', ['value' => strtolower($mineral->name)]) }}</p>
        @else
            <x-ui.table :caption="__('Local buying prices for :name, newest first', ['name' => $mineral->name])" min="700px" class="-mx-[15px] -mb-[15px]">
                <x-slot:head>
                    <x-ui.th>{{ __('Date') }}</x-ui.th>
                    <x-ui.th align="right">{{ __('Price paid') }}</x-ui.th>
                    <x-ui.th>{{ __('Where') }}</x-ui.th>
                    <x-ui.th>{{ __('Source') }}</x-ui.th>
                    <x-ui.th>{{ __('Entered by') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($entries as $p)
                    <tr wire:key="lp-{{ $p->id }}" @class(['bg-card-head' => $editing === $p->id])>
                        <td class="whitespace-nowrap px-[15px] py-2">{{ $p->recorded_on->apxDate() }}</td>
                        <td class="whitespace-nowrap px-[15px] py-2 text-right font-mono">{{ $p->shown() }}</td>
                        <td class="px-[15px] py-2 text-sm">{{ $p->location() }}</td>
                        <td class="px-[15px] py-2 text-sm">{{ $p->source }}</td>
                        <td class="px-[15px] py-2 text-sm text-muted-foreground">
                            {{ $p->author?->name ?? '—' }}
                            @if ($p->editor && $p->updated_by !== $p->created_by) <span class="block">{{ __('corrected by :name', ['name' => $p->editor->name]) }}</span> @endif
                        </td>
                        <td class="px-[15px] py-2">
                            @if ($can['update'])
                                <div class="flex justify-end gap-1">
                                    <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $p->id }})" :aria-label="__('Correct the local price for :location, :apx_date', ['location' => $p->location(), 'apx_date' => $p->recorded_on->apxDate()])">{{ __('Correct') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost-danger" wire:click="delete({{ $p->id }})" :aria-label="__('Remove the local price for :location, :apx_date', ['location' => $p->location(), 'apx_date' => $p->recorded_on->apxDate()])" :data-confirm-label="__('Remove')"
                                                 wire:confirm="Remove the local price for {{ $p->location() }} on {{ $p->recorded_on->apxDate() }}?">
                                        <x-ui.icon name="trash-2" />
                                    </x-ui.button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @if ($entries->hasPages()) <div class="mt-4"><x-ui.pager :rows="$entries" :sizes="false" /></div> @endif
        @endif
    </x-ui.card>
</div>
