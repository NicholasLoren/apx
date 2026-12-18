<div class="grid gap-5">
    <div class="flex flex-wrap items-end gap-3">
        <x-ui.field label="Period" for="rp-g" class="w-44"><x-ui.select id="rp-g" wire:model.live="grain" :options="App\Support\Reports\Reports::GRAINS" /></x-ui.field>
        <x-ui.field label="From" for="rp-f"><x-ui.input id="rp-f" type="date" wire:model.live="from" /></x-ui.field>
        <x-ui.field label="To" for="rp-t"><x-ui.input id="rp-t" type="date" wire:model.live="to" /></x-ui.field>
        <x-ui.button variant="default" class="ml-auto" :href="route('dashboard.reports.export', ['grain' => $grain, 'from' => $rangeFrom->toDateString(), 'to' => $rangeTo->toDateString()])"><x-ui.icon name="download" /> Export CSV</x-ui.button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($report['live'] as $label => $n)
            <div class="rounded border border-border bg-card px-[15px] py-3 shadow-panel"><p class="text-sm text-muted-foreground">{{ $label }}</p><p class="font-mono text-2xl font-semibold">{{ number_format($n) }}</p></div>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded border border-border bg-card shadow-panel" tabindex="0" role="region" aria-label="Report figures">
        <table class="w-full text-[15px]">
            <thead><tr class="border-b border-border text-sm text-muted-foreground">
                <th scope="col" class="sticky left-0 bg-card px-[15px] py-2 text-left font-semibold">{{ $rangeFrom->apxDate() }} to {{ $rangeTo->apxDate() }}</th>
                @foreach ($report['periods'] as $p) <th scope="col" class="whitespace-nowrap px-3 py-2 text-right font-semibold">{{ $p }}</th> @endforeach
                <th scope="col" class="px-3 py-2 text-right font-semibold">Total</th>
            </tr></thead>
            <tbody>
                @foreach ($report['rows'] as $key => $row)
                    <tr wire:key="rr-{{ $key }}" class="border-b border-border-soft last:border-0">
                        <th scope="row" class="sticky left-0 bg-card px-[15px] py-2 text-left font-semibold">{{ $row['label'] }}</th>
                        @foreach ($row['values'] as $v) <td class="whitespace-nowrap px-3 py-2 text-right font-mono">{{ is_int($v) ? number_format($v) : $v }}</td> @endforeach
                        <td class="whitespace-nowrap px-3 py-2 text-right font-mono font-semibold">{{ is_int($row['total']) ? number_format($row['total']) : $row['total'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-sm text-muted-foreground">
        Each figure counts records by the date of the event: sign-up, identity verified, listing or profile first published, consultation requested, exchange order completed, service order approved.
        @if ($money) Money is shown per currency, never converted. Commission is not charged yet (FR-83). @else Money figures need the finance permission. @endif
    </p>
</div>
