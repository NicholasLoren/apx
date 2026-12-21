@php
    $editable = $creating ? $can['create'] : ($page && $can['update']);
    $err = fn ($k) => $errors->first('form.'.$k);
    $help = $creating || $page?->kind === 'help';
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[280px_minmax(0,1fr)]">
    {{-- The pages, by kind and Help topic: pick one to edit. --}}
    <nav aria-label="{{ __('Pages') }}" class="grid gap-3">
        <div class="flex gap-2">
            <div class="min-w-0 flex-1"><x-ui.search id="pages-search" :label="__('Find a page')" wire:model.live.debounce.300ms="search" /></div>
            @if ($can['create'])
                <x-ui.button variant="default" class="flex-none" wire:click="create" :aria-label="__('Add a Help article')"><x-ui.icon name="plus" /></x-ui.button>
            @endif
        </div>
        <div class="max-h-[70dvh] overflow-y-auto rounded border border-border bg-card shadow-panel max-lg:max-h-72">
            @foreach ($groups as $group => $rows)
                @continue($rows->isEmpty())
                <h2 class="border-b border-border-soft bg-card-head px-3.5 py-2 text-[13px] font-semibold uppercase tracking-wide text-muted-foreground">{{ $group }}</h2>
                <ul>
                    @foreach ($rows as $p)
                        <li wire:key="p-{{ $p->id }}" class="border-b border-border-soft last:border-0">
                            <button type="button" wire:click="$set('slug', '{{ $p->slug }}')" @if (! $creating && $p->slug === $slug) aria-current="true" @endif
                                    class="flex w-full cursor-pointer items-baseline gap-2 px-3.5 py-2.5 text-left text-[15px] hover:bg-card-head aria-[current=true]:bg-card-head aria-[current=true]:font-bold aria-[current=true]:shadow-[inset_3px_0_0_var(--apx-cta)]">
                                <span class="min-w-0 flex-1 truncate">{{ $p->title }}</span>
                                @if (! $p->published_at) <x-ui.badge variant="outline">{{ __('Not live') }}</x-ui.badge>
                                @elseif ($p->draft) <x-ui.badge variant="primary">{{ __('Draft') }}</x-ui.badge> @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endforeach
            @if ($count === 0)
                <p class="px-3.5 py-4 text-sm text-muted-foreground">{{ __('No page matches “:search”.', ['search' => $search]) }}</p>
            @endif
        </div>
        <p class="text-sm text-muted-foreground">{{ __('Help articles appear in the') }} <a href="{{ route('help.index') }}">{{ __('Help Center') }}</a> {{ __('once published.') }}</p>
    </nav>

    @if ($creating || $page)
        <x-ui.card :title="$creating ? __('Add a Help article') : $page->title" wire:key="editor-{{ $creating ? 'new' : $page->id }}">
            @if ($page)
                <x-slot:heading>
                    <span class="flex-1"></span>
                    @if ($position && $can['update'] && $position[1] > 1)
                        <x-ui.button size="icon" variant="ghost" wire:click="move(-1)" :disabled="$position[0] === 0" :aria-label="__('Move :title up', ['title' => $page->title])"><x-ui.icon name="arrow-up" /></x-ui.button>
                        <x-ui.button size="icon" variant="ghost" wire:click="move(1)" :disabled="$position[0] === $position[1] - 1" :aria-label="__('Move :title down', ['title' => $page->title])"><x-ui.icon name="arrow-down" /></x-ui.button>
                    @endif
                    @if ($page->isPublished())
                        <a href="{{ $page->url() }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm">{{ __('View page') }} <x-ui.icon name="external-link" class="size-3.5" /></a>
                    @endif
                </x-slot:heading>
                <p class="text-sm text-muted-foreground">
                    {{ __('Address :value.', ['value' => parse_url($page->url(), PHP_URL_PATH)]) }}
                    @if ($page->isPublished()) {{ __('Published :apx_date.', ['apx_date' => $page->published_at->apxDate()]) }} @else {{ __('Not on the site.') }} @endif
                    {{ __('Last changed :apx_date_time:value.', ['apx_date_time' => $page->updated_at->apxDateTime(), 'value' => $page->editor ? ' by '.$page->editor->name : '']) }}
                </p>
                @if ($page->hasDraft())
                    <x-ui.alert variant="info" class="mt-4" :title="__('Unpublished changes')">
                        {{ __('The form shows a saved draft. Visitors still see the published version:value.', ['value' => $can['publish'] ? __(' until you publish it') : ' until someone who can publish puts it live']) }}
                    </x-ui.alert>
                @endif
            @endif
            @unless ($editable)
                <x-ui.alert variant="info" class="mt-4">{{ __('You can read the pages. Changing them needs the permission “Edit pages and Help”.') }}</x-ui.alert>
            @endunless

            <form wire:submit="save" class="mt-5 grid gap-5" novalidate>
                <fieldset @disabled(! $editable) class="grid gap-5">
                    <legend class="sr-only">{{ __('Page') }}</legend>

                    <div @class(['grid gap-5', 'sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => $help])>
                        <x-ui.field :label="__('Title')" for="pg-title" :error="$err('title')">
                            <x-ui.input id="pg-title" wire:model="form.title" maxlength="150" :invalid="(bool) $err('title')" />
                        </x-ui.field>
                        @if ($help)
                            <x-ui.field :label="__('Topic')" for="pg-section" :error="$err('section')">
                                <x-ui.select id="pg-section" wire:model="form.section" :options="App\Models\Page::SECTIONS" />
                            </x-ui.field>
                        @endif
                    </div>

                    <x-ui.field :label="__('Summary')" for="pg-summary" :error="$err('summary')" :hint="__('One or two sentences. Shown under the title and in search results.')">
                        <x-ui.textarea id="pg-summary" wire:model="form.summary" rows="2" maxlength="300" :invalid="(bool) $err('summary')" />
                    </x-ui.field>

                    {{-- Body: Markdown with a small toolbar, and a preview rendered the way the site renders it. --}}
                    <div class="grid gap-1.5" x-data="apxMarkdownToolbar">
                        <div class="flex flex-wrap items-end gap-3">
                            <label for="pg-body" class="font-semibold">{{ __('Text') }}</label>
                            <span class="flex-1"></span>
                            <div x-data="{ tab: $wire.entangle('tab').live }">
                                <x-ui.tabs model="tab" :selected="$tab" :items="['write' => __('Write'), 'preview' => __('Preview')]" :label="__('Write or preview')" controls="pg-body-panel" />
                            </div>
                        </div>
                        <div id="pg-body-panel" role="tabpanel">
                            <div @class(['grid gap-1.5', 'hidden' => $tab === 'preview'])>
                                @if ($editable)
                                    <div class="flex flex-wrap gap-1 rounded-t border border-b-0 border-input bg-card-head px-1.5 py-1" role="toolbar" aria-label="{{ __('Formatting') }}" aria-controls="pg-body">
                                        @foreach ([['bold', __('Bold'), 'wrap', '**'], ['italic', __('Italic'), 'wrap', '*'], ['heading-2', __('Heading'), 'line', '## '], ['heading-3', __('Smaller heading'), 'line', '### '], ['list', __('Bulleted list'), 'line', '- '], ['list-ordered', __('Numbered list'), 'line', '1. '], ['link', __('Link'), 'link', ''], ['table', __('Table'), 'table', ''], ['layout-grid', __('Cards'), 'cards', '']] as [$icon, $label, $how, $mark])
                                            <button type="button" class="grid size-9 cursor-pointer place-items-center rounded text-foreground hover:bg-card focus-visible:outline-2 focus-visible:outline-ring"
                                                    title="{{ $label }}" aria-label="{{ $label }}" x-on:click="apply('{{ $how }}', @js($mark))"><x-ui.icon :name="$icon" /></button>
                                        @endforeach
                                    </div>
                                @endif
                                <x-ui.textarea id="pg-body" x-ref="body" wire:model="form.body" rows="18" maxlength="100000" :class="$editable ? 'font-mono text-[15px] !rounded-t-none' : 'font-mono text-[15px]'" :invalid="(bool) $err('body')" aria-describedby="pg-body-hint pg-body-error" />
                                <p id="pg-body-hint" class="text-sm text-muted-foreground">
                                    {{ __('Markdown: **bold**, *italic*, ## heading, - list, [link text](/address). HTML is not allowed.') }}
                                    <span x-data="{ open: false }" class="inline">
                                        <button type="button" class="cursor-pointer text-link underline underline-offset-2" x-on:click="open = ! open" x-bind:aria-expanded="open">{{ __('Live values and layouts') }}</button>
                                        <span x-show="open" x-cloak class="mt-2 block">
                                            {{ __('Write these in braces and the page shows the current setting:') }}
                                            @foreach ($placeholders as $key => $value)
                                                <code class="font-mono">{{ '{'.$key.'}' }}</code> ({{ $value }}){{ $loop->last ? '.' : ',' }}
                                            @endforeach
                                            {{ __('A line holding only') }} <code class="font-mono">{cookie-settings}</code> {{ __('shows the button that reopens the cookie banner. A line holding only') }} <code class="font-mono">{cards}</code>, <code class="font-mono">{steps}</code> {{ __('or') }} <code class="font-mono">{checks}</code> {{ __('lays out the list after it as cards, numbered steps or a list with ticks. In cards and steps, write each item as') }} <code class="font-mono">:icon-name: **Title**: text</code>{{ __(', using a') }} <a href="https://lucide.dev/icons" class="text-link underline" target="_blank" rel="noopener">{{ __('Lucide icon') }}</a> {{ __('name.') }}
                                        </span>
                                    </span>
                                </p>
                                @if ($e = $err('body')) <p id="pg-body-error" class="text-sm font-semibold text-destructive" role="alert">{{ $e }}</p> @endif
                            </div>
                            @if ($tab === 'preview')
                                <div class="min-h-64 rounded border border-border bg-card p-5" wire:loading.class="opacity-60" wire:target="tab">
                                    <p class="mb-4 text-sm text-muted-foreground">{{ __('Preview of the form as it stands, not yet saved.') }}</p>
                                    <div class="apx-prose">{!! $preview !!}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($page?->kind === 'legal')
                        <label class="inline-flex min-h-11 w-fit cursor-pointer items-center gap-3 text-[15px]">
                            <input type="checkbox" wire:model="form.under_review" class="size-5 accent-primary">
                            <span><b class="font-semibold">{{ __('Show “Draft for legal review”') }}</b> <span class="block text-sm text-muted-foreground">{{ __('Untick once counsel has approved this notice (T-31).') }}</span></span>
                        </label>
                    @endif
                </fieldset>

                @if ($editable)
                    <div class="flex flex-wrap items-center gap-2 border-t border-border pt-5">
                        @if ($page && $can['publish'])
                            <x-ui.button type="button" wire:click="publish" wire:loading.attr="disabled" wire:target="publish">{{ $page->isPublished() ? __('Publish changes') : __('Publish') }}</x-ui.button>
                        @endif
                        <x-ui.button type="submit" :variant="$page && $can['publish'] ? 'default' : 'primary'" wire:loading.attr="disabled" wire:target="save">{{ $page?->isPublished() ? __('Save draft') : __('Save') }}</x-ui.button>
                        @if ($creating)
                            <x-ui.button variant="ghost" wire:click="cancelCreate">{{ __('Cancel') }}</x-ui.button>
                        @endif
                        @if ($page?->hasDraft())
                            <x-ui.button variant="ghost" wire:click="discardDraft" wire:confirm="Discard the unpublished changes to {{ $page->title }}? The form goes back to what is on the site.">{{ __('Discard draft') }}</x-ui.button>
                        @endif
                        <span class="flex-1"></span>
                        @if ($page && ! $page->isSystem())
                            @if ($page->isPublished() && $can['publish'])
                                <x-ui.button variant="ghost" wire:click="unpublish" wire:confirm="Take {{ $page->title }} off the site? It stays here and can be published again.">{{ __('Take off the site') }}</x-ui.button>
                            @endif
                            @if ($can['delete'])
                                <x-ui.button variant="ghost-danger" wire:click="delete" wire:confirm="Move {{ $page->title }} to the trash? It can be restored from the trash for {{ config('privacy.trash_days') }} days.">
                                    <x-ui.icon name="trash-2" /> {{ __('Move to trash') }}
                                </x-ui.button>
                            @endif
                        @endif
                    </div>
                @endif
            </form>
        </x-ui.card>
    @else
        <x-ui.empty icon="file-text" :title="__('No pages yet')" />
    @endif
</div>
