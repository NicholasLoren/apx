@php
    use App\Support\Format;
    use App\Support\HomeContent;
    [$latest, $change, $history] = $summary;
    $err = fn ($k) => $errors->first('form.'.$k);
    $editable = $editing ? $can['update'] : $can['create'];
    $usd = fn ($amount, $unit) => HomeContent::price((float) $amount, '/'.$unit);
@endphp

<div class="grid items-start gap-6 lg:grid-cols-[300px_minmax(0,1fr)]">
    {{-- The minerals, with their latest price. --}}
    <nav aria-label="Minerals" class="grid gap-3">
        <x-ui.search id="prices-search" label="Find a mineral" wire:model.live.debounce.300ms="search" />
        <ul class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($minerals as $m)
                <li wire:key="pm-{{ $m->id }}" class="border-b border-border-soft last:border-0">
                    <button type="button" wire:click="$set('slug', '{{ $m->slug }}')" @if ($m->slug === $slug) aria-current="true" @endif
                            class="flex w-full cursor-pointer items-baseline gap-2 px-3.5 py-2.5 text-left text-[15px] hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:font-bold aria-[current=true]:shadow-[inset_3px_0_0_var(--apx-cta)]">
                        <span class="min-w-0 flex-1 truncate">{{ $m->name }}</span>
                        @if ($m->latest_amount !== null)
                            <span class="flex-none font-mono text-[13px] font-normal">{{ $usd($m->latest_amount, $m->latest_unit) }}</span>
                        @else
                            <span class="flex-none text-[13px] font-normal text-muted-foreground">No price</span>
                        @endif
                    </button>
                </li>
            @empty
                <li class="px-3.5 py-4 text-sm text-muted-foreground">No mineral matches “{{ $search }}”.</li>
            @endforelse
        </ul>
        <p class="text-sm text-muted-foreground">Minerals come from <a href="{{ route('dashboard.atlas') }}">Atlas content</a>; units from <a href="{{ route('dashboard.settings.list', 'units') }}">Settings → Dropdown lists</a>.</p>
    </nav>

    @if ($mineral)
        <div class="grid gap-6" wire:key="prices-{{ $mineral->id }}">
            <x-ui.card :title="$mineral->name">
                @if ($mineral->published)
                    <x-slot:heading>
                        <span class="flex-1"></span>
                        <a href="{{ route('atlas.show', $mineral->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm">View page <x-ui.icon name="external-link" class="size-3.5" /></a>
                    </x-slot:heading>
                @endif

                @if ($latest)
                    <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
                        <div>
                            <p class="font-mono text-3xl font-semibold">{{ $usd($latest->amount, $latest->unit) }}</p>
                            <p class="mt-1 text-sm">
                                @if ($change !== null) <x-apx.change :value="$change" /> <span class="text-muted-foreground">over 30 days.</span> @endif
                                <span class="text-muted-foreground">Latest entry {{ $latest->recorded_on->apxDate() }}{{ $latest->sample ? ', a sample price' : ($latest->source ? ', '.$latest->source : '') }}.</span>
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
                    <p class="text-muted-foreground">No price yet. The site says “No market feed” for {{ strtolower($mineral->name) }} until you record one.</p>
                @endif

                @if ($samples && $can['update'])
                    <x-ui.alert variant="info" class="mt-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex-1">{{ $samples }} {{ Str::plural('entry', $samples) }} are sample prices from the install. The site labels them as samples.</span>
                            <x-ui.button size="sm" variant="default" wire:click="removeSamples" data-confirm-label="Remove samples"
                                         wire:confirm="Remove the {{ $samples }} sample {{ Str::plural('price', $samples) }} of {{ $mineral->name }}? Prices you recorded stay.">Remove sample prices</x-ui.button>
                        </div>
                    </x-ui.alert>
                @endif
            </x-ui.card>

            @if ($editable)
                <x-ui.card :title="$editing ? 'Correct an entry' : 'Record a price'">
                    <form wire:submit="save" class="grid gap-5" novalidate>
                        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,180px)]">
                            <x-ui.field label="Price in US dollars" for="pr-amount" :error="$err('amount')">
                                <x-ui.money-input id="pr-amount" currency="USD" wire:model="form.amount" :invalid="(bool) $err('amount')" aria-describedby="pr-amount-error" />
                            </x-ui.field>
                            <x-ui.field label="Unit" for="pr-unit" :error="$err('unit')">
                                <x-ui.select id="pr-unit" wire:model="form.unit" :options="$units" :invalid="(bool) $err('unit')" />
                            </x-ui.field>
                            <x-ui.field label="Date" for="pr-date" :error="$err('recorded_on')" hint="The day the price is for.">
                                <x-ui.input id="pr-date" type="date" wire:model="form.recorded_on" max="{{ today()->toDateString() }}" :invalid="(bool) $err('recorded_on')" aria-describedby="pr-date-hint pr-date-error" />
                            </x-ui.field>
                        </div>
                        <x-ui.field label="Source" for="pr-source" :error="$err('source')" hint="Where the price comes from, e.g. LME cash settlement or Fastmarkets. Shown next to the price on the site.">
                            <x-ui.input id="pr-source" wire:model="form.source" maxlength="255" :invalid="(bool) $err('source')" aria-describedby="pr-source-hint pr-source-error" />
                        </x-ui.field>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $editing ? 'Save correction' : 'Record price' }}</x-ui.button>
                            @if ($editing) <x-ui.button variant="ghost" wire:click="cancelEdit">Cancel</x-ui.button> @endif
                        </div>
                    </form>
                </x-ui.card>
            @elseif (! $can['create'] && ! $can['update'])
                <x-ui.alert variant="info">You can see prices. Recording them needs the permission “Create prices”.</x-ui.alert>
            @endif

            <x-ui.card title="Entries">
                @if ($entries->isEmpty())
                    <p class="text-muted-foreground">No entries yet.</p>
                @else
                    <x-ui.table caption="Price entries for {{ $mineral->name }}, newest first" min="620px" class="-mx-[15px] -mb-[15px]">
                        <x-slot:head>
                            <x-ui.th>Date</x-ui.th>
                            <x-ui.th align="right">Price</x-ui.th>
                            <x-ui.th>Source</x-ui.th>
                            <x-ui.th>Entered by</x-ui.th>
                            <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                        </x-slot:head>
                        @foreach ($entries as $p)
                            <tr wire:key="pe-{{ $p->id }}" @class(['bg-card-head' => $editing === $p->id])>
                                <td class="whitespace-nowrap px-[15px] py-2">{{ $p->recorded_on->apxDate() }}</td>
                                <td class="whitespace-nowrap px-[15px] py-2 text-right font-mono">{{ $usd($p->amount, $p->unit) }}</td>
                                <td class="px-[15px] py-2 text-sm">
                                    @if ($p->sample) <x-ui.badge variant="outline">Sample</x-ui.badge> @else {{ $p->source ?: '—' }} @endif
                                </td>
                                <td class="px-[15px] py-2 text-sm text-muted-foreground">
                                    {{ $p->author?->name ?? ($p->sample ? 'Install' : '—') }}
                                    @if ($p->editor && $p->updated_by !== $p->created_by) <span class="block">corrected by {{ $p->editor->name }}</span> @endif
                                </td>
                                <td class="px-[15px] py-2">
                                    @if ($can['update'])
                                        <div class="flex justify-end gap-1">
                                            <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $p->id }})" aria-label="Correct the entry for {{ $p->recorded_on->apxDate() }}">Correct</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost-danger" wire:click="delete({{ $p->id }})" aria-label="Remove the entry for {{ $p->recorded_on->apxDate() }}" data-confirm-label="Remove"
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
        </div>
    @else
        <x-ui.empty icon="trending-up" title="No minerals yet">
            Add minerals in <a href="{{ route('dashboard.atlas') }}">Atlas content</a> first.
        </x-ui.empty>
    @endif
</div>
