{{-- Settings → Search: check Meilisearch and rebuild its index (T-22). --}}
@php $synced = Illuminate\Support\Facades\Cache::get('search:synced_at'); @endphp
<x-ui.card :title="__('Meilisearch')" :description="__('Save your changes first: these use the saved address and key.')">
    <p class="text-sm">
        @if (App\Support\Search\Meilisearch::on())
            {{ $synced ? __('The index was last rebuilt :when.', ['when' => Illuminate\Support\Carbon::parse($synced)->diffForHumans()]) : __('The index has not been built yet: rebuild it now.') }}
            @if (Illuminate\Support\Facades\Cache::has('search:down')) <b class="text-destructive">{{ __('Meilisearch failed in the last five minutes; the database search is answering.') }}</b> @endif
        @else
            {{ __('The site searches the database. To use Meilisearch, install it on a server (meilisearch.com has a one-line installer and a cloud service), enter its address and key above, test, rebuild the index, then choose Meilisearch.') }}
        @endif
    </p>
    @if ($canEdit && filled(setting('search.host')))
        <div class="mt-3 flex flex-wrap gap-2">
            <x-ui.button variant="default" wire:click="testSearch" wire:loading.attr="disabled" wire:target="testSearch,rebuildSearch"><x-ui.icon name="activity" /> {{ __('Test the connection') }}</x-ui.button>
            <x-ui.button variant="default" wire:click="rebuildSearch" wire:loading.attr="disabled" wire:target="testSearch,rebuildSearch"><x-ui.icon name="refresh-cw" /> {{ __('Rebuild the index now') }}</x-ui.button>
        </div>
    @endif
    @if ($testResult)
        <x-ui.alert :variant="$testResult['ok'] ? 'success' : 'danger'" class="mt-4">{{ $testResult['message'] }}</x-ui.alert>
    @endif
</x-ui.card>
