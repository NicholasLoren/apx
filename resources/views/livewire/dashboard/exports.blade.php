@php
    $badge = ['queued' => ['outline', 'Waiting'], 'running' => ['primary', 'Preparing'], 'ready' => ['success', 'Ready'], 'failed' => ['danger', 'Failed']];
@endphp

<div @if ($working) wire:poll.4s @endif>
    <x-ui.card flush>
        @if ($exports->isEmpty())
            <x-ui.empty icon="download" :title="__('No exports yet')">
                {{ __('Exports of more than :value rows are prepared here while you keep working. Start one from Export on any list.', ['value' => \App\Support\Format::number(config('exports.now'))]) }}
            </x-ui.empty>
        @else
            <x-ui.table :caption="__('My exports')" min="640px">
                <x-slot:head>
                    <x-ui.th>{{ __('List') }}</x-ui.th>
                    <x-ui.th>{{ __('Status') }}</x-ui.th>
                    <x-ui.th align="right">{{ __('Rows') }}</x-ui.th>
                    <x-ui.th>{{ __('Asked for') }}</x-ui.th>
                    <x-ui.th>{{ __('Deleted on') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($exports as $e)
                    @php [$variant, $label] = $e->status === 'ready' && ! $e->isReady() ? ['outline', 'Expired'] : $badge[$e->status] ?? ['outline', $e->status]; @endphp
                    <tr wire:key="export-{{ $e->id }}">
                        <td class="px-3 py-2.5 first:pl-[15px]"><b class="font-semibold">{{ ucfirst(str_replace('-', ' ', $e->name)) }}</b> <span class="font-mono text-xs text-muted-foreground">{{ strtoupper($e->format) }}</span></td>
                        <td class="px-3 py-2.5">
                            <x-ui.badge :variant="$variant">@if ($e->status === 'running') <x-ui.icon name="loader-circle" class="size-3 animate-spin" /> @endif {{ $label }}</x-ui.badge>
                            @if ($e->status === 'failed') <span class="ml-1 text-sm text-muted-foreground">{{ __('Try again from the list.') }}</span> @endif
                        </td>
                        <td class="px-3 py-2.5 text-right font-mono text-sm">{{ $e->rows !== null ? \App\Support\Format::number($e->rows) : '—' }}</td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-muted-foreground" title="{{ $e->created_at->apxDateTime() }}">{{ $e->created_at->diffForHumans(short: true) }}</td>
                        <td class="px-3 py-2.5 whitespace-nowrap text-muted-foreground">{{ $e->expires_at?->apxDate() ?? '—' }}</td>
                        <td class="px-3 py-2.5 pr-[15px] text-right whitespace-nowrap">
                            @if ($e->isReady())
                                <x-ui.button size="sm" href="{{ route('dashboard.exports.download', $e) }}" download><x-ui.icon name="download" /> {{ __('Download') }}</x-ui.button>
                            @endif
                            @unless (in_array($e->status, ['queued', 'running'], true))
                                <x-ui.button size="sm" variant="ghost-danger" wire:click="remove({{ $e->id }})" :aria-label="__('Delete export of ').str_replace('-', ' ', $e->name)"><x-ui.icon name="trash-2" /></x-ui.button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</div>
