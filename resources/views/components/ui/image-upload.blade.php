{{--
    APX UI · Image upload with an editor. Pick or drop photos; each opens in an editor to crop
    (free, 4:3, 3:2, 16:9, 1:1), rotate, flip, zoom, adjust brightness, contrast and saturation,
    and choose the size, before it uploads. Keys in the editor: arrows move the crop (Shift:
    faster), + and - zoom, R rotates. The browser sends WebP; the server stores an optimised WebP
    (App\Support\WebpImage). Cropper.js loads only when the editor first opens.

    <x-ui.image-upload model="incoming" :min="[640, 480]" hint="Select several at once" />

    `aspect` ("1:1", "4:3" …) fixes the crop shape, for avatars and icons.
    "From a link" takes the address of a photo on a public website: the server fetches it
    (App\Support\Files\RemoteImage) and it opens in the same editor. Shown to signed-in people
    while Settings → Uploads → Allow photos from a link is on; `:links="false"` hides it.
    `model` is a Livewire property (an array when `multiple`); each batch replaces it, so the
    component should add it to its list in updated…(). Without `model` the edited photos are only
    shown (styleguide).
--}}
@props(['model' => null, 'multiple' => true, 'max' => 2400, 'min' => [0, 0], 'label' => null, 'hint' => null, 'id' => null, 'aspect' => null, 'links' => true])

@php
    $id ??= 'img-'.($model ?? 'demo');
    $linkUrl = $links && auth()->check() && setting('uploads.photo_links') ? route('images.from-link') : null;
    $label ??= $multiple ? __('Add photos') : __('Add a photo');
    $tool = 'grid size-9 cursor-pointer place-items-center rounded border border-border bg-card text-foreground hover:bg-card-head disabled:opacity-40';
    $seg = 'h-8 cursor-pointer rounded px-2.5 text-sm font-semibold aria-pressed:bg-primary aria-pressed:text-primary-foreground hover:bg-card-head aria-pressed:hover:bg-primary-hover';
@endphp

<div {{ $attributes }} x-data="imageUpload({ model: @js($model), multiple: @js((bool) $multiple), max: {{ (int) $max }}, min: @js(array_values($min)), aspect: @js($aspect), linkUrl: @js($linkUrl), csrf: @js($linkUrl ? csrf_token() : null) })">
    <label for="{{ $id }}" class="flex cursor-pointer flex-col items-center gap-1.5 rounded border-2 border-dashed px-4 py-6 text-center hover:border-link"
           :class="dragOver ? 'border-link bg-link/5' : 'border-border'"
           @dragover.prevent="dragOver = true" @dragleave.prevent="dragOver = false" @drop.prevent="drop($event)">
        <x-ui.icon name="image-plus" class="size-6 text-muted-foreground" />
        <span class="font-semibold text-link">{{ $label }}</span>
        <span class="text-sm text-muted-foreground" x-show="! uploading">{{ $hint ?? 'Or drop them here. You can crop and adjust each one.' }}</span>
        <span class="w-full max-w-60" x-show="uploading" x-cloak role="status">
            <span class="text-sm text-muted-foreground">{{ __('Uploading…') }} <span x-text="progress + '%'"></span></span>
            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-border"><span class="block h-full bg-primary transition-[width]" :style="`width: ${progress}%`"></span></span>
        </span>
        <input type="file" id="{{ $id }}" @change="pick($event)" @if ($multiple) multiple @endif accept="image/jpeg,image/png,image/webp" class="sr-only">
    </label>
    @if ($linkUrl)
        <div class="mt-2">
            <button type="button" x-show="! linkOpen" @click="linkOpen = true; $nextTick(() => $refs.link.focus())" class="inline-flex cursor-pointer items-center gap-1.5 text-sm font-semibold text-link hover:underline">
                <x-ui.icon name="link" class="size-4" /> {{ __('Or use a photo from a link') }}
            </button>
            <div x-show="linkOpen" x-cloak class="grid min-w-0 gap-1.5">
                <label for="{{ $id }}-link" class="text-sm font-bold">{{ __('Photo address') }}</label>
                <div class="flex flex-wrap gap-2">
                    <input type="url" id="{{ $id }}-link" x-ref="link" x-model="link" inputmode="url" autocomplete="off" maxlength="2000" placeholder="{{ __('https://…') }}"
                           @keydown.enter.prevent="fromLink()" @keydown.escape.stop="linkOpen = false; link = ''"
                           class="h-9 pointer-coarse:h-11 w-full min-w-0 flex-[1_1_12rem] rounded border border-input bg-card px-2.5 text-sm">
                    <x-ui.button size="sm" x-on:click="fromLink()" x-bind:disabled="fetching || ! link.trim()">
                        <span x-show="! fetching">{{ __('Get photo') }}</span><span x-show="fetching" x-cloak>{{ __('Getting it…') }}</span>
                    </x-ui.button>
                    <x-ui.button size="sm" variant="ghost" x-on:click="linkOpen = false; link = ''">{{ __('Cancel') }}</x-ui.button>
                </div>
                <p class="text-xs text-muted-foreground">{{ __('Paste the address of the photo itself (right-click it, then Copy image address). Only use photos you have the right to use.') }}</p>
            </div>
        </div>
    @endif
    <p x-show="error" x-cloak x-text="error" class="mt-2 text-sm font-semibold text-destructive" role="alert"></p>

    @unless ($model)
        <ul x-show="results.length" x-cloak class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-3">
            <template x-for="r in results" :key="r.src">
                <li class="overflow-hidden rounded border border-border">
                    <img :src="r.src" :alt="r.name" class="aspect-[4/3] w-full object-cover">
                    <p class="truncate px-2 py-1 font-mono text-xs text-muted-foreground" x-text="`${r.name} · ${r.kb} KB`"></p>
                </li>
            </template>
        </ul>
    @endunless

    {{-- The editor --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[60] grid place-items-center p-2 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title"
             @keydown.escape.window="if (open) cancel()" @keydown="key($event)">
            <div class="absolute inset-0 bg-black/60" @click="cancel()"></div>
            <div x-trap.noscroll="open" class="relative flex max-h-[96dvh] w-full max-w-[1040px] flex-col overflow-hidden rounded border border-border bg-card shadow-2xl">
                <div class="flex flex-none items-center gap-3 border-b border-border px-4 py-3">
                    <x-ui.icon name="crop" class="size-5 text-muted-foreground" />
                    <h2 id="{{ $id }}-title" class="min-w-0 flex-1 truncate text-lg font-bold [font-stretch:100%] tracking-normal">
                        {{ __('Edit photo') }} <span x-show="total > 1" x-text="`${idx + 1} of ${total}`"></span>
                        <span class="ml-1 text-sm font-normal text-muted-foreground" x-text="name"></span>
                    </h2>
                    <button type="button" @click="cancel()" class="grid size-9 cursor-pointer place-items-center rounded hover:bg-card-head" aria-label="{{ __('Close without adding') }}"><x-ui.icon name="x" class="size-5" /></button>
                </div>

                <div class="grid min-h-0 flex-1 overflow-y-auto md:grid-cols-[minmax(0,1fr)_280px] md:overflow-hidden">
                    <div class="relative grid min-h-[300px] place-items-center bg-muted p-2 md:min-h-0">
                        <div class="h-[min(58dvh,560px)] w-full"><img x-ref="img" alt="{{ __('Photo being edited') }}" class="block max-w-full"></div>
                        <p x-show="loading" class="absolute inset-0 grid place-items-center bg-muted/80 text-sm font-semibold" role="status">{{ __('Loading the photo…') }}</p>
                    </div>

                    <div class="grid content-start gap-4 border-t border-border p-4 md:overflow-y-auto md:border-t-0 md:border-l">
                        <fieldset x-show="! fixed">
                            <legend class="mb-1.5 text-sm font-bold">{{ __('Crop') }}</legend>
                            <div class="flex flex-wrap gap-1">
                                @foreach (['free' => 'Free', '4:3' => '4:3', '3:2' => '3:2', '16:9' => '16:9', '1:1' => 'Square'] as $k => $text)
                                    <button type="button" class="{{ $seg }}" :aria-pressed="(aspect === @js($k)).toString()" @click="setAspect(@js($k))">{{ $text }}</button>
                                @endforeach
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend class="mb-1.5 text-sm font-bold">{{ __('Turn and zoom') }}</legend>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" class="{{ $tool }}" @click="rotate(-90)" aria-label="{{ __('Rotate left') }}" title="{{ __('Rotate left (Shift R)') }}"><x-ui.icon name="rotate-ccw" /></button>
                                <button type="button" class="{{ $tool }}" @click="rotate(90)" aria-label="{{ __('Rotate right') }}" title="{{ __('Rotate right (R)') }}"><x-ui.icon name="rotate-cw" /></button>
                                <button type="button" class="{{ $tool }}" @click="flip('x')" aria-label="{{ __('Flip left to right') }}" title="{{ __('Flip left to right') }}"><x-ui.icon name="flip-horizontal-2" /></button>
                                <button type="button" class="{{ $tool }}" @click="flip('y')" aria-label="{{ __('Flip upside down') }}" title="{{ __('Flip upside down') }}"><x-ui.icon name="flip-vertical-2" /></button>
                                <button type="button" class="{{ $tool }}" @click="zoom(0.1)" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in (+)') }}"><x-ui.icon name="zoom-in" /></button>
                                <button type="button" class="{{ $tool }}" @click="zoom(-0.1)" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out (-)') }}"><x-ui.icon name="zoom-out" /></button>
                            </div>
                        </fieldset>
                        <fieldset class="grid gap-2">
                            <legend class="mb-0.5 text-sm font-bold">{{ __('Adjust') }}</legend>
                            @foreach (['b' => [__('Brightness'), 'sun'], 'c' => [__('Contrast'), 'contrast'], 's' => [__('Saturation'), 'droplet']] as $k => [$text, $icon])
                                <label class="grid grid-cols-[18px_1fr_42px] items-center gap-2 text-sm">
                                    <x-ui.icon :name="$icon" class="size-4 text-muted-foreground" />
                                    <span class="sr-only">{{ $text }}</span>
                                    <input type="range" min="50" max="150" step="1" x-model.number="{{ $k }}" class="w-full accent-primary" aria-label="{{ $text }}">
                                    <span class="text-right font-mono text-xs" x-text="{{ $k }} + '%'"></span>
                                </label>
                            @endforeach
                        </fieldset>
                        <div>
                            <label for="{{ $id }}-size" class="mb-1.5 block text-sm font-bold">{{ __('Size') }}</label>
                            <select id="{{ $id }}-size" x-model.number="size" class="h-9 w-full rounded border border-input bg-card px-2 text-sm">
                                <template x-for="n in sizes" :key="n"><option :value="n" x-text="`Up to ${n} px`"></option></template>
                            </select>
                            <p class="mt-1.5 font-mono text-xs text-muted-foreground" x-text="`${out[0]} × ${out[1]} px, WebP`"></p>
                            @if (($min[0] ?? 0) > 0)
                                <p x-show="tooSmall" x-cloak class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ __('Too small: photos need at least :value × :value2 px. Crop less, or choose a bigger photo.', ['value' => $min[0], 'value2' => $min[1]]) }}</p>
                            @endif
                        </div>
                        <button type="button" @click="reset()" class="inline-flex w-fit cursor-pointer items-center gap-1.5 text-sm font-semibold text-link hover:underline"><x-ui.icon name="undo-2" class="size-4" /> {{ __('Start over') }}</button>
                        <p class="text-xs text-muted-foreground">{{ __('Arrows move the crop, + and − zoom, R rotates.') }}</p>
                    </div>
                </div>

                <div class="flex flex-none flex-wrap items-center justify-end gap-2.5 border-t border-border bg-card-head px-4 py-3">
                    <x-ui.button variant="default" x-show="total > 1" x-on:click="skip()">{{ __('Skip this photo') }}</x-ui.button>
                    <x-ui.button variant="default" x-on:click="cancel()">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button x-ref="apply" x-on:click="apply()" x-bind:disabled="loading || tooSmall">
                        <x-ui.icon name="check" /> <span x-text="idx + 1 < total ? 'Add and next' : (total > 1 ? 'Add photos' : 'Add photo')">{{ __('Add photo') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>
</div>
