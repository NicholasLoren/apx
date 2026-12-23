@php
    $editable = $creating ? $can['create'] : ($item && $can['update']);
    $err = fn ($k) => $errors->first('form.'.$k);
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
    {{-- The review queue and what is live: pick one to edit. --}}
    <nav aria-label="{{ __('News items') }}" class="grid gap-3">
        <div class="flex gap-2">
            <div class="min-w-0 flex-1"><x-ui.search id="news-search" :label="__('Find a news item')" wire:model.live.debounce.300ms="search" /></div>
            @if ($can['create'])
                <x-ui.button variant="default" class="flex-none" wire:click="create" :aria-label="__('Add a news item')"><x-ui.icon name="plus" /></x-ui.button>
            @endif
        </div>
        <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['review' => 'Awaiting review', 'published' => 'Published'] as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-[3px] px-2 py-1.5 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }} <span class="font-mono text-xs">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @forelse ($items as $n)
                <button type="button" wire:key="n-{{ $n->id }}" wire:click="open({{ $n->id }})" @if ($editing === $n->id) aria-current="true" @endif
                        class="block w-full cursor-pointer border-b border-border-soft px-3.5 py-2.5 text-left last:border-0 hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:shadow-[inset_3px_0_0_var(--color-primary)]">
                    <span class="line-clamp-2 text-[15px] font-semibold">{{ $n->title }}</span>
                    <span class="mt-0.5 block text-[13px] text-muted-foreground">{{ $n->countryName() }} · {{ $n->source_date->apxDate() }}@if ($n->news_source_id && $n->summary === '') · <b class="font-semibold text-claim">{{ __('Imported: needs a summary') }}</b>@endif</span>
                </button>
            @empty
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ $show === 'review' ? __('Nothing waiting for review.') : __('Nothing published yet.') }}</p>
            @endforelse
        </div>
    </nav>

    <div class="min-w-0">
        @if (! $creating && ! $item)
            <x-ui.empty icon="newspaper" :title="__('Mineral news')">
                {{ __('Write a short summary of a report, in your own words, with its source and link, or open an imported draft. It waits here until someone with permission to publish approves it.') }}
            </x-ui.empty>
            <div class="mt-6"><livewire:dashboard.news-sources /></div>
        @else
            <x-ui.card :title="$creating ? __('New news item') : $item->title">
                @if ($item)
                    <p class="-mt-1 mb-4 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        @if ($item->isPublished())
                            <x-ui.badge variant="success">{{ __('Published') }}</x-ui.badge> {{ $item->published_at->apxDate() }}{{ $item->publisher ? ' by '.$item->publisher->name : '' }}
                        @else
                            <x-ui.badge variant="outline">{{ __('Awaiting review') }}</x-ui.badge>
                        @endif
                        <span>{{ $item->author ? __('Added by :name', ['name' => $item->author->name]) : ($item->news_source_id ? __('Imported by the news reader') : __('Added by —')) }}</span>
                    </p>
                @endif

                @if ($item?->import_excerpt)
                    {{-- FR-123: the feed's own words, to read, never to publish --}}
                    <div class="mb-5 rounded border border-border-soft bg-card-head p-3 text-sm">
                        <p class="font-semibold">{{ __('Imported from :source. The article says:', ['source' => $item->source?->name ?? __('a news source')]) }}</p>
                        <blockquote class="mt-1 text-muted-foreground">{{ $item->import_excerpt }}</blockquote>
                        <p class="mt-2"><a href="{{ $item->source_url }}" target="_blank" rel="noopener noreferrer">{{ __('Read the whole article') }} <x-ui.icon name="external-link" class="inline size-3.5" /></a>
                            · {{ __('Then write the summary below in your own words, check the source name and date, and choose the minerals.') }}</p>
                    </div>
                @endif
                <form wire:submit="save" class="grid gap-5" novalidate>
                    <fieldset @disabled(! $editable) class="grid gap-5">
                        <legend class="sr-only">{{ __('News item') }}</legend>
                        <x-ui.field :label="__('Headline')" for="nw-title" :error="$err('title')">
                            <x-ui.input id="nw-title" wire:model="form.title" maxlength="160" :invalid="(bool) $err('title')" />
                        </x-ui.field>
                        <x-ui.field :label="__('Summary')" for="nw-summary" :error="$err('summary')" :hint="__('Two or three sentences in your own words. Do not copy the article.')">
                            <x-ui.textarea id="nw-summary" wire:model="form.summary" rows="4" maxlength="1000" :invalid="(bool) $err('summary')" />
                        </x-ui.field>
                        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,180px)]">
                            <x-ui.field :label="__('Source')" for="nw-source" :error="$err('source_name')" :hint="__('Who published it, e.g. New Vision.')">
                                <x-ui.input id="nw-source" wire:model="form.source_name" maxlength="120" :invalid="(bool) $err('source_name')" />
                            </x-ui.field>
                            <x-ui.field :label="__('Country')" for="nw-country" :error="$err('country')">
                                <x-ui.select id="nw-country" wire:model="form.country" :options="App\Models\NewsItem::COUNTRIES" :invalid="(bool) $err('country')" />
                            </x-ui.field>
                            <x-ui.field :label="__('Date')" for="nw-date" :error="$err('source_date')" :hint="__('When the source published it.')">
                                <x-ui.input id="nw-date" type="date" wire:model="form.source_date" :invalid="(bool) $err('source_date')" />
                            </x-ui.field>
                        </div>
                        <x-ui.field :label="__('Link to the article')" for="nw-url" :error="$err('source_url')">
                            <x-ui.input id="nw-url" type="url" wire:model="form.source_url" maxlength="500" :placeholder="__('https://')" :invalid="(bool) $err('source_url')" />
                        </x-ui.field>

                        <div x-data="{ q: '' }" role="group" aria-labelledby="nw-min-label">
                            <div class="mb-1.5 flex flex-wrap items-baseline gap-x-3">
                                <span id="nw-min-label" class="font-semibold">{{ __('Minerals') }}</span>
                                <span class="text-sm text-muted-foreground" x-text="$wire.form.minerals.length + ' chosen'">{{ __(':value chosen', ['value' => count($form['minerals'])]) }}</span>
                            </div>
                            <input type="search" x-model="q" placeholder="{{ __('Filter minerals') }}" aria-label="{{ __('Filter minerals') }}"
                                   class="mb-2 h-9 w-full max-w-72 rounded border border-input bg-card px-2.5 text-[15px] focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20">
                            <ul class="grid max-h-48 gap-x-4 overflow-y-auto rounded border border-border px-3 py-1 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($minerals as $id => $name)
                                    <li wire:key="nm-{{ $id }}" x-show="! q || @js(mb_strtolower($name)).includes(q.toLowerCase())">
                                        <label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-[15px]">
                                            <input type="checkbox" value="{{ $id }}" wire:model="form.minerals" class="size-[18px] accent-primary"> {{ $name }}
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($e = $errors->first('form.minerals*')) <p class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $e }}</p> @endif
                        </div>

                        <div class="grid gap-3">
                            <label class="inline-flex min-h-11 w-fit cursor-pointer items-center gap-3 text-[15px]">
                                <input type="checkbox" wire:model.live="form.discovery" class="size-5 accent-primary"> {{ __('It reports a discovery or a new resource claim') }}
                            </label>
                            @if ($form['discovery'])
                                <x-ui.field :label="__('Who makes the claim')" for="nw-claim" :error="$err('claimed_by')" :hint="__('Shown with the item, e.g. the company, the ministry or the survey.')">
                                    <x-ui.input id="nw-claim" wire:model="form.claimed_by" maxlength="160" :invalid="(bool) $err('claimed_by')" />
                                </x-ui.field>
                            @endif
                        </div>
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($editable)
                            <x-ui.button type="submit" :variant="$can['publish'] && ! $item?->isPublished() ? 'default' : 'primary'" wire:loading.attr="disabled" wire:target="save">
                                {{ $item?->isPublished() ? __('Save changes') : __('Save draft') }}
                            </x-ui.button>
                        @endif
                        @if ($can['publish'] && ($creating ? $can['create'] : true) && ! $item?->isPublished())
                            <x-ui.button wire:click="publish" wire:loading.attr="disabled" wire:target="publish">{{ __('Publish') }}</x-ui.button>
                        @endif
                        @if ($can['publish'] && $item?->isPublished())
                            <x-ui.button variant="default" wire:click="unpublish" wire:confirm="Take “{{ $item->title }}” off the news page?">{{ __('Take off the site') }}</x-ui.button>
                        @endif
                        <x-ui.button variant="ghost" wire:click="close">{{ __('Close') }}</x-ui.button>
                        @if ($item && $can['delete'])
                            <x-ui.button variant="ghost-danger" class="ml-auto" wire:click="delete" :data-confirm-label="__('Remove')" wire:confirm="Remove “{{ $item->title }}”? This cannot be undone.">
                                <x-ui.icon name="trash-2" /> {{ __('Remove') }}
                            </x-ui.button>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        @endif
    </div>
</div>
