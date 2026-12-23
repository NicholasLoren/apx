@php $err = fn ($k) => $errors->first('form.'.$k); @endphp
<div>
    <x-ui.card :title="__('News sources')">
        <p class="-mt-1 mb-3 text-sm text-muted-foreground">
            {{ $on ? __('New articles from these feeds become drafts here every :hours hours. Nothing is published by itself.', ['hours' => setting('news.fetch_hours')]) : __('Reading the sources is turned off in Settings → Mineral news.') }}
        </p>
        <ul class="divide-y divide-border-soft">
            @forelse ($sources as $s)
                <li wire:key="ns-{{ $s->id }}" class="grid gap-1 py-2.5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-3">
                    <span class="min-w-0">
                        <b>{{ $s->name }}</b>
                        @unless ($s->active) <x-ui.badge variant="outline">{{ __('Paused') }}</x-ui.badge> @endunless
                        @if ($s->last_error) <x-ui.badge variant="danger">{{ __('Failing') }}</x-ui.badge> @endif
                        <span class="block truncate text-[13px] text-muted-foreground">
                            {{ __(App\Models\NewsItem::COUNTRIES[$s->country] ?? $s->country) }} ·
                            {{ $s->last_fetched_at ? __('read :when, :n new', ['when' => $s->last_fetched_at->diffForHumans(), 'n' => $s->last_found]) : __('not read yet') }}
                            @if ($s->waiting) · {{ trans_choice(':count draft waiting|:count drafts waiting', $s->waiting) }} @endif
                        </span>
                        @if ($s->last_error) <span class="block text-[13px] text-destructive">{{ $s->last_error }}</span> @endif
                    </span>
                    @if ($canEdit)
                        <span class="flex flex-wrap gap-1">
                            @if ($s->active) <x-ui.button size="sm" variant="default" wire:click="fetch({{ $s->id }})" wire:loading.attr="disabled" wire:target="fetch({{ $s->id }})">{{ __('Read now') }}</x-ui.button> @endif
                            <x-ui.button size="sm" variant="ghost" wire:click="edit({{ $s->id }})">{{ __('Edit') }}</x-ui.button>
                        </span>
                    @endif
                </li>
            @empty
                <li class="py-3 text-sm text-muted-foreground">{{ __('No sources yet.') }}</li>
            @endforelse
        </ul>

        @if ($adding || $editing)
            <form wire:submit="save" class="mt-4 grid gap-4 border-t border-border pt-4" novalidate>
                <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_180px]">
                    <x-ui.field :label="__('Name')" for="ns-name" :error="$err('name')"><x-ui.input id="ns-name" wire:model="form.name" maxlength="120" /></x-ui.field>
                    <x-ui.field :label="__('Country')" for="ns-country" :error="$err('country')"><x-ui.select id="ns-country" wire:model="form.country" :options="App\Models\NewsItem::COUNTRIES" /></x-ui.field>
                </div>
                <x-ui.field :label="__('Feed address (RSS or Atom)')" for="ns-url" :error="$err('feed_url')" :hint="__('Most news sites have one at /feed or /rss. A Google News search works too: https://news.google.com/rss/search?q=…')">
                    <x-ui.input id="ns-url" type="url" wire:model="form.feed_url" maxlength="500" :placeholder="__('https://')" />
                </x-ui.field>
                <x-ui.field :label="__('Words that make an article relevant')" for="ns-kw" :error="$err('keywords')" :hint="__('Separated by commas. Empty: the list in Settings → Mineral news. * takes every article.')">
                    <x-ui.input id="ns-kw" wire:model="form.keywords" maxlength="500" />
                </x-ui.field>
                <x-ui.checkbox id="ns-active" wire:model="form.active" :label="__('Read this source')" />
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button type="submit">{{ __('Save source') }}</x-ui.button>
                    <x-ui.button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</x-ui.button>
                    @if ($editing)
                        <x-ui.button type="button" variant="ghost-danger" class="ml-auto" wire:click="remove({{ $editing }})" wire:confirm="{{ __('Remove this source? Items it brought in stay.') }}">{{ __('Remove') }}</x-ui.button>
                    @endif
                </div>
            </form>
        @endif

        @if ($canEdit && ! $adding && ! $editing)
            <x-slot:footer><x-ui.button variant="default" wire:click="add"><x-ui.icon name="plus" /> {{ __('Add a source') }}</x-ui.button></x-slot:footer>
        @endif
    </x-ui.card>
</div>
