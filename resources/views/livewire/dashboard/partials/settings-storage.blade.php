{{-- Settings → File storage: test the bucket, see where files are, and how to move them (P0-16). --}}
@php
    $where = Spatie\MediaLibrary\MediaCollections\Models\Media::selectRaw('disk, count(*) as n, sum(size) as bytes')->groupBy('disk')->get();
    $label = ['local' => __('This server, private'), 'public' => __('This server, public'), 'bucket-private' => __('Bucket, private'), 'bucket-public' => __('Bucket, public')];
    $bucketOn = App\Support\Files\Disks::bucketOn();
@endphp

<x-ui.card :title="__('Test the bucket')" :description="__('Save your changes first: the test uses the saved details. It writes a small file to the bucket, reads it back and deletes it, in the private and the public folder.')">
    @if ($canEdit)
        <x-ui.button variant="default" wire:click="testStorage" wire:loading.attr="disabled" wire:target="testStorage"><x-ui.icon name="hard-drive" /> {{ __('Test the bucket') }}</x-ui.button>
    @endif
    @if ($testResult)
        <x-ui.alert :variant="$testResult['ok'] ? 'success' : 'danger'" class="mt-4">{{ $testResult['message'] }}</x-ui.alert>
    @endif
</x-ui.card>

<x-ui.card :title="__('Where files are now')">
    <p class="text-sm">{{ $bucketOn ? __('New files go to the bucket.') : __('New files stay on this server.') }}</p>
    @if ($where->isNotEmpty())
        <ul class="mt-2 grid gap-1 text-sm">
            @foreach ($where as $w)
                <li><b>{{ $label[$w->disk] ?? $w->disk }}</b>: {{ trans_choice(':count file|:count files', $w->n) }} · {{ Illuminate\Support\Number::fileSize((int) $w->bytes) }}</li>
            @endforeach
        </ul>
    @endif
    <p class="mt-3 text-sm text-muted-foreground">
        {{ __('Files already on this server keep working after the switch. To move them into the bucket, run this on the server once the test passes:') }}
        <code class="font-mono">php artisan apx:storage:move</code>
        {{ __('(add --dry-run to count them first). Make a backup before you do.') }}
    </p>
</x-ui.card>
