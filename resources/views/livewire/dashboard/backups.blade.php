@php
    $badge = ['done' => 'success', 'failed' => 'danger', 'running' => 'primary'];
@endphp

<div class="space-y-4" @if ($running) wire:poll.5s @endif>
    @foreach ($problems as $problem)
        <x-ui.alert variant="warning">{{ $problem }}</x-ui.alert>
    @endforeach

    <x-ui.card>
        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-64 flex-1 text-[15px]">
                <p>{{ __('Every day at :time the database and every uploaded file are saved in one encrypted file, kept for :days days.', ['time' => config('backup.time'), 'days' => config('backup.keep_days')]) }}</p>
                <p class="mt-1 text-muted-foreground">
                    @if (config('backup.disk'))
                        {{ __('A second copy goes to the :disk disk.', ['disk' => config('backup.disk')]) }}
                    @else
                        {{ __('The files stay on this server only. Set BACKUP_DISK to keep a second copy elsewhere, or download one now and then.') }}
                    @endif
                </p>
            </div>
            <x-ui.button wire:click="backUpNow" wire:loading.attr="disabled" :disabled="$running"><x-ui.icon name="database-backup" /> {{ __('Back up now') }}</x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card flush>
        @if ($backups->isEmpty())
            <x-ui.empty icon="database-backup" :title="__('No backups yet')">{{ __('The first one runs tonight, or start one now.') }}</x-ui.empty>
        @else
            <x-ui.table :caption="__('Backups')" min="720px">
                <x-slot:head>
                    <x-ui.th>{{ __('Started') }}</x-ui.th>
                    <x-ui.th>{{ __('Status') }}</x-ui.th>
                    <x-ui.th align="right">{{ __('Size') }}</x-ui.th>
                    <x-ui.th>{{ __('Contents') }}</x-ui.th>
                    <x-ui.th>{{ __('How') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($backups as $b)
                    <tr wire:key="backup-{{ $b->id }}" class="align-top">
                        <td class="px-3 py-2.5 whitespace-nowrap first:pl-[15px]" title="{{ $b->created_at->apxDateTime() }}">{{ $b->created_at->apxDateTime() }}</td>
                        <td class="px-3 py-2.5">
                            <x-ui.badge :variant="$b->pruned_at ? 'outline' : ($badge[$b->status] ?? 'outline')">@if ($b->status === 'running') <x-ui.icon name="loader-circle" class="size-3 animate-spin" /> @endif {{ $b->statusLabel() }}</x-ui.badge>
                            @if ($b->offsite && ! $b->pruned_at) <x-ui.badge variant="outline">{{ __('Copy off-site') }}</x-ui.badge> @endif
                            @if ($b->error) <p class="mt-1 max-w-md text-sm text-muted-foreground">{{ $b->error }}</p> @endif
                        </td>
                        <td class="px-3 py-2.5 text-right font-mono text-sm whitespace-nowrap">{{ $b->sizeLabel() ?: '—' }}</td>
                        <td class="px-3 py-2.5 text-sm text-muted-foreground">
                            @if ($b->meta)
                                {{ __('Database (:size) and :count files', ['size' => \App\Support\Format::bytes($b->meta['database_bytes'] ?? 0), 'count' => \App\Support\Format::number($b->meta['files'] ?? 0)]) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-sm whitespace-nowrap text-muted-foreground">{{ $b->triggerLabel() }}</td>
                        <td class="px-3 py-2.5 pr-[15px] text-right whitespace-nowrap">
                            @if ($canDownload && $b->available())
                                <x-ui.button size="sm" href="{{ route('dashboard.backups.download', $b) }}" download><x-ui.icon name="download" /> {{ __('Download') }}</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</div>
