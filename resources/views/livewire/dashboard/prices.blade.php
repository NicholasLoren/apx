@php
    use App\Support\Format;
    use App\Support\HomeContent;
    [$latest, $change, $history] = $summary;
    $err = fn ($k) => $errors->first('form.'.$k);
    $qerr = fn ($k) => $errors->first('quote.'.$k);
    $derr = fn ($k) => $errors->first('demand.'.$k);
    $editable = $editing ? $can['update'] : $can['create'];
    $usd = fn ($amount, $unit) => HomeContent::price((float) $amount, '/'.$unit);
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[300px_minmax(0,1fr)]">
    {{-- The minerals, with their latest price. --}}
    <nav aria-label="{{ __('Minerals') }}" class="grid gap-3">
        <x-ui.search id="prices-search" :label="__('Find a mineral')" wire:model.live.debounce.300ms="search" />
        <ul class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($minerals as $m)
                <li wire:key="pm-{{ $m->id }}" class="border-b border-border-soft last:border-0">
                    <button type="button" wire:click="$set('slug', '{{ $m->slug }}')" @if ($m->slug === $slug) aria-current="true" @endif
                            class="flex w-full cursor-pointer items-baseline gap-2 px-3.5 py-2.5 text-left text-[15px] hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:font-bold aria-[current=true]:shadow-[inset_3px_0_0_var(--apx-cta)]">
                        <span class="min-w-0 flex-1 truncate">{{ $m->name }}</span>
                        @if ($m->quoted)
                            <x-ui.badge variant="primary" class="flex-none">{{ __('Quote') }}</x-ui.badge>
                        @elseif ($m->latest_on && HomeContent::isStale(substr($m->latest_on, 0, 10)))
                            <x-ui.badge variant="outline" class="flex-none"><x-ui.icon name="clock" />{{ __('Out of date') }}</x-ui.badge>
                        @endif
                        @if ($m->latest_amount !== null)
                            <span class="flex-none font-mono text-[13px] font-normal">{{ $usd($m->latest_amount, $m->latest_unit) }}</span>
                        @else
                            <span class="flex-none text-[13px] font-normal text-muted-foreground">{{ __('No price') }}</span>
                        @endif
                    </button>
                </li>
            @empty
                <li class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('No mineral matches “:search”.', ['search' => $search]) }}</li>
            @endforelse
        </ul>
        <p class="text-sm text-muted-foreground">{{ __('Minerals come from') }} <a href="{{ route('dashboard.atlas') }}">{{ __('Atlas content') }}</a>{{ __('; units from') }} <a href="{{ route('dashboard.settings.list', 'units') }}">{{ __('Settings → Dropdown lists') }}</a>.</p>
    </nav>

    @if ($mineral)
        <div class="grid grid-cols-1 gap-6" wire:key="prices-{{ $mineral->id }}">
            <x-ui.card :title="$mineral->name">
                @if ($mineral->published)
                    <x-slot:heading>
                        <span class="flex-1"></span>
                        <a href="{{ route('atlas.show', $mineral->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm">{{ __('View page') }} <x-ui.icon name="external-link" class="size-3.5" /></a>
                    </x-slot:heading>
                @endif

                @if ($latest)
                    <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
                        <div>
                            <p class="font-mono text-3xl font-semibold">{{ $usd($latest->amount, $latest->unit) }}</p>
                            <p class="mt-1 text-sm">
                                @if ($change !== null) <x-apx.change :value="$change" /> <span class="text-muted-foreground">{{ __('over 30 days.') }}</span> @endif
                                <span class="text-muted-foreground">{{ __('Latest entry :apx_date:value:value2.', ['apx_date' => $latest->recorded_on->apxDate(), 'value' => $latest->sample ? __(', a sample price') : ($latest->source ? ', '.$latest->source : ''), 'value2' => $latest->basis ? ' ('.$latest->basis.')' : '']) }}</span>
                            </p>
                        </div>
                        @if ($path = HomeContent::trend($history))
                            @php $up = ($change ?? 0) >= 0; @endphp
                            <svg viewBox="0 0 110 30" class="block h-14 w-full max-w-72" preserveAspectRatio="none" role="img" aria-label="Trend over the last 30 days, {{ $up ? 'up' : 'down' }}; the entries are listed below">
                                <path d="{{ $path }}" fill="none" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" class="{{ $up ? 'stroke-up' : 'stroke-down' }}" />
                            </svg>
                        @endif
                    </div>
                @else
                    <p class="text-muted-foreground">{{ __('No price yet. The site says “No market feed” for :value until you record one.', ['value' => strtolower($mineral->name)]) }}</p>
                @endif

                @if ($activeQuote)
                    <x-ui.alert variant="info" class="mt-5">
                        {{ __('The site shows the manual quote of') }} <b class="font-mono">{{ $usd($activeQuote->amount, $activeQuote->unit) }}</b> {{ __('instead of this price until :apx_date_time.', ['apx_date_time' => $activeQuote->expires_at->apxDateTime()]) }}
                    </x-ui.alert>
                @elseif ($latest && $stale)
                    <x-ui.alert variant="info" class="mt-5">
                        {{ __('This price is out of date (older than :stale_hours hours after its day). The site still shows it, marked “Out of date”, until a newer price is recorded.', ['stale_hours' => setting('prices.stale_hours')]) }}
                    </x-ui.alert>
                @endif

                @if ($samples && $can['update'])
                    <x-ui.alert variant="info" class="mt-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex-1">{{ __(':samples :value are sample prices from the install. The site labels them as samples.', ['samples' => $samples, 'value' => Str::plural('entry', $samples)]) }}</span>
                            <x-ui.button size="sm" variant="default" wire:click="removeSamples" :data-confirm-label="__('Remove samples')"
                                         wire:confirm="Remove the {{ $samples }} sample {{ Str::plural('price', $samples) }} of {{ $mineral->name }}? Prices you recorded stay.">{{ __('Remove sample prices') }}</x-ui.button>
                        </div>
                    </x-ui.alert>
                @endif
            </x-ui.card>

            @if ($editable)
                <x-ui.card :title="$editing ? __('Correct an entry') : __('Record a price')">
                    <form wire:submit="save" class="grid gap-5" novalidate>
                        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,180px)]">
                            <x-ui.field :label="__('Price in US dollars')" for="pr-amount" :error="$err('amount')">
                                <x-ui.money-input id="pr-amount" currency="USD" wire:model="form.amount" :invalid="(bool) $err('amount')" aria-describedby="pr-amount-error" />
                            </x-ui.field>
                            <x-ui.field :label="__('Unit')" for="pr-unit" :error="$err('unit')">
                                <x-ui.select id="pr-unit" wire:model="form.unit" :options="$units" :invalid="(bool) $err('unit')" />
                            </x-ui.field>
                            <x-ui.field :label="__('Date')" for="pr-date" :error="$err('recorded_on')" :hint="__('The day the price is for.')">
                                <x-ui.input id="pr-date" type="date" wire:model="form.recorded_on" max="{{ today()->toDateString() }}" :invalid="(bool) $err('recorded_on')" aria-describedby="pr-date-hint pr-date-error" />
                            </x-ui.field>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.field :label="__('Source')" for="pr-source" :error="$err('source')" :hint="__('Where the price comes from, e.g. LME or Fastmarkets. Shown next to the price on the site.')">
                                <x-ui.input id="pr-source" wire:model="form.source" maxlength="255" :invalid="(bool) $err('source')" aria-describedby="pr-source-hint pr-source-error" />
                            </x-ui.field>
                            <x-ui.field :label="__('Basis')" for="pr-basis" :error="$err('basis')" :hint="__('What the price is for, e.g. 99.99% Cu, cash settlement. Optional.')">
                                <x-ui.input id="pr-basis" wire:model="form.basis" maxlength="120" :invalid="(bool) $err('basis')" aria-describedby="pr-basis-hint pr-basis-error" />
                            </x-ui.field>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $editing ? __('Save correction') : __('Record price') }}</x-ui.button>
                            @if ($editing) <x-ui.button variant="ghost" wire:click="cancelEdit">{{ __('Cancel') }}</x-ui.button> @endif
                        </div>
                    </form>
                </x-ui.card>
            @elseif (! $can['create'] && ! $can['update'])
                <x-ui.alert variant="info">{{ __('You can see prices. Recording them needs the permission “Create prices”.') }}</x-ui.alert>
            @endif

            @if ($can['override'])
                <x-ui.card :title="__('Manual quote')" :description="__('A quote replaces the price shown on the site until its end date, for example while a feed is wrong or a market is closed. The site labels it as a manual quote.')">
                    @if ($activeQuote)
                        <div class="mb-5 flex flex-wrap items-start justify-between gap-3 rounded border border-border-soft bg-card-head px-4 py-3">
                            <div class="text-sm">
                                <p><b class="font-mono text-base">{{ $usd($activeQuote->amount, $activeQuote->unit) }}</b>{{ __(':value, until :apx_date_time', ['value' => $activeQuote->basis ? ', '.$activeQuote->basis : '', 'apx_date_time' => $activeQuote->expires_at->apxDateTime()]) }}</p>
                                <p class="mt-1 text-muted-foreground">{{ $activeQuote->reason }} · {{ $activeQuote->author?->name ?? 'Unknown' }}, {{ $activeQuote->created_at->apxDateTime() }}</p>
                            </div>
                            <x-ui.button size="sm" variant="default" wire:click="endQuote({{ $activeQuote->id }})" :data-confirm-label="__('End quote')"
                                         wire:confirm="End the quote for {{ $mineral->name }} now? The site shows the latest entry again.">{{ __('End now') }}</x-ui.button>
                        </div>
                    @endif
                    <form wire:submit="setQuote" class="grid gap-5" novalidate>
                        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,180px)]">
                            <x-ui.field :label="__('Quote in US dollars')" for="q-amount" :error="$qerr('amount')">
                                <x-ui.money-input id="q-amount" currency="USD" wire:model="quote.amount" :invalid="(bool) $qerr('amount')" aria-describedby="q-amount-error" />
                            </x-ui.field>
                            <x-ui.field :label="__('Unit')" for="q-unit" :error="$qerr('unit')">
                                <x-ui.select id="q-unit" wire:model="quote.unit" :options="$quoteUnits" :invalid="(bool) $qerr('unit')" />
                            </x-ui.field>
                            <x-ui.field :label="__('Ends on')" for="q-expires" :error="$qerr('expires_on')" :hint="__('At the end of that day.')">
                                <x-ui.input id="q-expires" type="date" wire:model="quote.expires_on" min="{{ $today }}" max="{{ $quoteMax }}" :invalid="(bool) $qerr('expires_on')" aria-describedby="q-expires-hint q-expires-error" />
                            </x-ui.field>
                        </div>
                        <x-ui.field :label="__('Basis')" for="q-basis" :error="$qerr('basis')" :hint="__('Optional, e.g. 65% WO₃ concentrate, ex-works Kabale.')">
                            <x-ui.input id="q-basis" wire:model="quote.basis" maxlength="120" :invalid="(bool) $qerr('basis')" aria-describedby="q-basis-hint q-basis-error" />
                        </x-ui.field>
                        <x-ui.field :label="__('Reason')" for="q-reason" :error="$qerr('reason')" :hint="__('For the team and the audit log; not shown on the site.')">
                            <x-ui.textarea id="q-reason" rows="2" wire:model="quote.reason" maxlength="500" :invalid="(bool) $qerr('reason')" aria-describedby="q-reason-hint q-reason-error" />
                        </x-ui.field>
                        <div><x-ui.button type="submit" wire:loading.attr="disabled" wire:target="setQuote">{{ $activeQuote ? __('Replace quote') : __('Set quote') }}</x-ui.button></div>
                    </form>
                    @if ($pastQuotes->isNotEmpty())
                        <h3 class="mt-6 mb-2 text-sm font-semibold">{{ __('Earlier quotes') }}</h3>
                        <ul class="grid gap-1.5 text-sm">
                            @foreach ($pastQuotes as $q)
                                <li wire:key="pq-{{ $q->id }}">
                                    <span class="font-mono">{{ $usd($q->amount, $q->unit) }}</span>
                                    <span class="text-muted-foreground">{{ __('from :apx_date, :value. :reason', ['apx_date' => $q->created_at->apxDate(), 'value' => $q->ended_at ? 'ended '.$q->ended_at->apxDate().($q->ender ? ' by '.$q->ender->name : '') : 'expired '.$q->expires_at->apxDate(), 'reason' => $q->reason]) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @elseif ($activeQuote)
                <x-ui.alert variant="info">{{ __('Manual quotes need the permission “Set manual price quotes”.') }}</x-ui.alert>
            @endif

            @if ($can['demand'])
                <x-ui.card :title="__('Reported global demand')" :description="__('Shown on the mineral\'s atlas page as reported demand with its year and source, never as a live figure.')">
                    <form wire:submit="saveDemand" class="grid gap-5" novalidate>
                        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,140px)_minmax(0,120px)]">
                            <x-ui.field :label="__('Figure')" for="d-value" :error="$derr('value')">
                                <x-ui.number-input id="d-value" :decimals="3" wire:model="demand.value" :invalid="(bool) $derr('value')" aria-describedby="d-value-error" />
                            </x-ui.field>
                            <x-ui.field :label="__('Unit')" for="d-unit" :error="$derr('unit')" :hint="__('e.g. Mt, kt, t')">
                                <x-ui.input id="d-unit" wire:model="demand.unit" maxlength="20" :invalid="(bool) $derr('unit')" aria-describedby="d-unit-hint d-unit-error" />
                            </x-ui.field>
                            <x-ui.field :label="__('Year')" for="d-year" :error="$derr('year')">
                                <x-ui.input id="d-year" type="number" inputmode="numeric" min="1950" max="{{ now()->year }}" wire:model="demand.year" :invalid="(bool) $derr('year')" aria-describedby="d-year-error" />
                            </x-ui.field>
                        </div>
                        <x-ui.field :label="__('Source')" for="d-source" :error="$derr('source')" :hint="__('e.g. USGS Mineral Commodity Summaries 2025.')">
                            <x-ui.input id="d-source" wire:model="demand.source" maxlength="255" :invalid="(bool) $derr('source')" aria-describedby="d-source-hint d-source-error" />
                        </x-ui.field>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveDemand">{{ __('Save demand') }}</x-ui.button>
                            @if ($mineral->demand())
                                <x-ui.button variant="ghost" wire:click="clearDemand" :data-confirm-label="__('Remove')"
                                             wire:confirm="Remove the reported demand for {{ $mineral->name }}? The atlas page stops showing it.">{{ __('Remove') }}</x-ui.button>
                            @endif
                        </div>
                    </form>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Entries')">
                @if ($entries->isEmpty())
                    <p class="text-muted-foreground">{{ __('No entries yet.') }}</p>
                @else
                    <x-ui.table :caption="__('Price entries for :name, newest first', ['name' => $mineral->name])" min="620px" class="-mx-[15px] -mb-[15px]">
                        <x-slot:head>
                            <x-ui.th>{{ __('Date') }}</x-ui.th>
                            <x-ui.th align="right">{{ __('Price') }}</x-ui.th>
                            <x-ui.th>{{ __('Source') }}</x-ui.th>
                            <x-ui.th>{{ __('Entered by') }}</x-ui.th>
                            <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                        </x-slot:head>
                        @foreach ($entries as $p)
                            <tr wire:key="pe-{{ $p->id }}" @class(['bg-card-head' => $editing === $p->id])>
                                <td class="whitespace-nowrap px-[15px] py-2">{{ $p->recorded_on->apxDate() }}</td>
                                <td class="whitespace-nowrap px-[15px] py-2 text-right font-mono">{{ $usd($p->amount, $p->unit) }}</td>
                                <td class="px-[15px] py-2 text-sm">
                                    @if ($p->sample) <x-ui.badge variant="outline">{{ __('Sample') }}</x-ui.badge> @else {{ $p->source ?: '—' }} @endif
                                    @if ($p->basis) <span class="block text-muted-foreground">{{ $p->basis }}</span> @endif
                                </td>
                                <td class="px-[15px] py-2 text-sm text-muted-foreground">
                                    {{ $p->author?->name ?? ($p->sample ? __('Install') : '—') }}
                                    @if ($p->editor && $p->updated_by !== $p->created_by) <span class="block">{{ __('corrected by :name', ['name' => $p->editor->name]) }}</span> @endif
                                </td>
                                <td class="px-[15px] py-2">
                                    @if ($can['update'])
                                        <div class="flex justify-end gap-1">
                                            <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $p->id }})" :aria-label="__('Correct the entry for :apx_date', ['apx_date' => $p->recorded_on->apxDate()])">{{ __('Correct') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost-danger" wire:click="delete({{ $p->id }})" :aria-label="__('Remove the entry for :apx_date', ['apx_date' => $p->recorded_on->apxDate()])" :data-confirm-label="__('Remove')"
                                                         wire:confirm="Remove the {{ $mineral->name }} price for {{ $p->recorded_on->apxDate() }}? The site shows the entry before it instead.">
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

            <livewire:dashboard.local-prices :mineral-id="$mineral->id" :key="'local-'.$mineral->id" />
        </div>
    @else
        <x-ui.empty icon="trending-up" :title="__('No minerals yet')">
            {{ __('Add minerals in') }} <a href="{{ route('dashboard.atlas') }}">{{ __('Atlas content') }}</a> {{ __('first.') }}
        </x-ui.empty>
    @endif
</div>
