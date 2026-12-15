@php
    $info = $groups[$group];
    $changedFromDefault = fn ($name) => ($saved[$name] ?? null) !== ($defaults[$name] ?? null) && $fields[$name]->type !== 'image';
@endphp

<div class="grid items-start gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
    {{-- Sections: a list on wide screens, a select on phones. --}}
    <nav aria-label="Settings sections" class="max-lg:hidden">
        <ul class="overflow-hidden rounded border border-border bg-card shadow-panel">
            @foreach ($groups as $key => [$label, , , $icon])
                <li class="border-b border-border-soft last:border-0">
                    <button type="button" wire:click="$set('group', '{{ $key }}')" @if ($key === $group) aria-current="page" @endif
                            class="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-3 text-left text-[15px] hover:bg-card-head aria-[current=page]:bg-card-head aria-[current=page]:font-bold aria-[current=page]:shadow-[inset_3px_0_0_var(--apx-cta)]">
                        <x-ui.icon :name="$icon" class="size-4 text-muted-foreground" /> {{ $label }}
                    </button>
                </li>
            @endforeach
        </ul>
    </nav>
    <div class="lg:hidden">
        <x-ui.field label="Section" for="settings-section">
            <x-ui.select id="settings-section" wire:model.live="group" :options="collect($groups)->map(fn ($g) => $g[0])->all()" />
        </x-ui.field>
    </div>

    <x-ui.card :title="$info[0]" wire:key="group-{{ $group }}">
        <p class="max-w-[70ch] text-[15px] text-muted-foreground">{{ $info[1] }}</p>
        @unless ($canEdit)
            <x-ui.alert variant="info" class="mt-4">You can see these settings. Changing them needs the permission “{{ $info[2]->label() }}”.</x-ui.alert>
        @endunless
        @if ($last)
            <p class="mt-2 text-sm text-muted-foreground">Last changed {{ $last->updated_at->apxDateTime() }}{{ $last->editor ? ' by '.$last->editor->name : '' }}.</p>
        @endif

        <form wire:submit="save" class="mt-6 grid gap-6" novalidate>
            <fieldset @disabled(! $canEdit) class="grid gap-6">
                <legend class="sr-only">{{ $info[0] }}</legend>
                @foreach ($fields as $name => $field)
                    @php
                        $fid = 'set-'.$name;
                        $err = $errors->first('values.'.$name) ?: $errors->first('images.'.$name);
                    @endphp
                    <div wire:key="field-{{ $group }}-{{ $name }}" class="grid gap-x-8 gap-y-2 border-t border-border-soft pt-5 first:border-0 first:pt-0 md:grid-cols-[minmax(0,240px)_minmax(0,1fr)]">
                        <div>
                            <label for="{{ $fid }}" class="font-semibold" @if ($field->type === 'bool' || $field->type === 'multiselect') id="{{ $fid }}-label" @endif>{{ $field->label }}</label>
                            @if ($changedFromDefault($name)) <x-ui.badge variant="outline" class="ml-1.5 align-middle">Changed</x-ui.badge> @endif
                            @if ($field->hint) <p id="{{ $fid }}-hint" class="mt-1 text-sm text-muted-foreground">{{ $field->hint }}</p> @endif
                        </div>

                        <div class="min-w-0">
                            @switch($field->type)
                                @case('textarea')
                                    <x-ui.textarea id="{{ $fid }}" wire:model="values.{{ $name }}" rows="3" :invalid="(bool) $err" aria-describedby="{{ $fid }}-hint {{ $fid }}-error" />
                                    @break
                                @case('number')
                                    <x-ui.number-input id="{{ $fid }}" wire:model="values.{{ $name }}" :decimals="$field->decimals" :suffix="$field->suffix" :invalid="(bool) $err" class="max-w-80" />
                                    <p class="mt-1 text-sm text-muted-foreground">From {{ App\Support\Format::number($field->min) }} to {{ App\Support\Format::number($field->max) }}. Default {{ App\Support\Format::number($field->default) }}.</p>
                                    @break
                                @case('bool')
                                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 text-[15px]">
                                        <input type="checkbox" id="{{ $fid }}" wire:model="values.{{ $name }}" class="size-5 accent-primary" aria-describedby="{{ $fid }}-hint">
                                        <span x-data x-text="$wire.values['{{ $name }}'] ? 'On' : 'Off'">{{ ($values[$name] ?? false) ? 'On' : 'Off' }}</span>
                                    </label>
                                    @break
                                @case('select')
                                @case('font')
                                    <div class="max-w-md"><x-ui.select id="{{ $fid }}" wire:model="values.{{ $name }}" :options="$field->options" :invalid="(bool) $err" aria-describedby="{{ $fid }}-hint {{ $fid }}-error" /></div>
                                    @break
                                @case('multiselect')
                                    <div x-data="{ q: '' }" role="group" aria-labelledby="{{ $fid }}-label" class="max-w-xl">
                                        @if (count($field->options) > 12)
                                            <input type="search" id="{{ $fid }}" x-model="q" placeholder="Filter" aria-label="Filter {{ strtolower($field->label) }}"
                                                   class="mb-2 h-9 w-full max-w-72 rounded border border-input bg-card px-2.5 text-[15px] focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20">
                                        @endif
                                        <ul @class(['grid gap-x-4 sm:grid-cols-2', 'max-h-64 overflow-y-auto rounded border border-border px-3' => count($field->options) > 12])>
                                            @php $chosen = $values[$name] ?? []; @endphp
                                            @foreach (collect($field->options)->sortBy(fn ($l, $k) => in_array($k, $chosen, true) ? 0 : 1, SORT_REGULAR, false) as $value => $optLabel)
                                                <li x-show="! q || @js(strtolower($optLabel)).includes(q.toLowerCase())">
                                                    <label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-[15px]">
                                                        <input type="checkbox" value="{{ $value }}" wire:model="values.{{ $name }}" class="size-[18px] accent-primary"> {{ $optLabel }}
                                                    </label>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    @break
                                @case('color')
                                    <div x-data="{ hex: $wire.entangle('values.{{ $name }}'),
                                                   get ink() { const n = parseInt((this.hex || '#000000').slice(1), 16); const c = [n >> 16, (n >> 8) & 255, n & 255].map(v => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4 }); const L = .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; return (1.05 / (L + .05)) >= ((L + .05) / .05) ? '#ffffff' : '#000000' } }"
                                         class="flex flex-wrap items-center gap-3">
                                        <input type="color" x-model="hex" aria-label="{{ $field->label }}: pick" class="h-11 w-14 cursor-pointer rounded border border-input bg-card p-1">
                                        <input id="{{ $fid }}" x-model.blur="hex" maxlength="7" spellcheck="false" @if ($err) aria-invalid="true" @endif aria-describedby="{{ $fid }}-hint {{ $fid }}-error"
                                               class="h-11 w-32 rounded border border-input bg-card px-3 font-mono text-base shadow-inset focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20 aria-invalid:border-destructive">
                                        <span class="inline-flex h-10 items-center rounded px-4 font-semibold" :style="`background:${hex};color:${ink}`" aria-hidden="true">Button preview</span>
                                    </div>
                                    @break
                                @case('phone')
                                    <x-ui.phone-input id="{{ $fid }}" wire:model="values.{{ $name }}" :invalid="(bool) $err" class="max-w-md" />
                                    @break
                                @case('image')
                                    @php $url = $saved[$name] ?? null; @endphp
                                    <div class="grid gap-3">
                                        @if ($url)
                                            <div class="flex flex-wrap items-center gap-4">
                                                <span @class(['grid place-items-center rounded border border-border p-3', 'bg-zinc-900' => str_ends_with($name, '_dark'), 'bg-card-head' => ! str_ends_with($name, '_dark')])>
                                                    <img src="{{ $url }}" alt="Current {{ strtolower($field->label) }}" @class(['max-h-16 max-w-60 object-contain', 'size-16' => $field->aspect])>
                                                </span>
                                                @if ($canEdit) <x-ui.button size="sm" variant="ghost-danger" wire:click="removeImage('{{ $name }}')" wire:confirm="Remove the {{ strtolower($field->label) }}?">Remove</x-ui.button> @endif
                                            </div>
                                        @endif
                                        @if ($canEdit)
                                            <x-ui.image-upload :model="'images.'.$name" :multiple="false" :max="$field->aspect ? 512 : 1200" :min="$field->minSize"
                                                               :aspect="$field->aspect ? '1:1' : null" :label="$url ? 'Replace' : 'Add a picture'" :id="$fid" hint="Or drop it here. You can crop it first." />
                                        @elseif (! $url)
                                            <p class="text-sm text-muted-foreground">None. The built-in {{ $name === 'favicon' ? 'crystal icon' : 'crystal mark' }} is used.</p>
                                        @endif
                                    </div>
                                    @break
                                @default
                                    <x-ui.input id="{{ $fid }}" :type="$field->type === 'url' ? 'url' : ($field->type === 'email' ? 'email' : 'text')" wire:model="values.{{ $name }}" :invalid="(bool) $err"
                                                class="max-w-xl" aria-describedby="{{ $fid }}-hint {{ $fid }}-error" />
                            @endswitch
                            @if ($err) <p id="{{ $fid }}-error" class="mt-1.5 text-sm font-semibold text-destructive" role="alert">{{ $err }}</p> @endif
                        </div>
                    </div>
                @endforeach
            </fieldset>

            @if ($canEdit)
                <div class="flex flex-wrap items-center gap-2 border-t border-border pt-5">
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">Save {{ strtolower($info[0]) }}</x-ui.button>
                    <span class="flex-1"></span>
                    <x-ui.button variant="ghost" wire:click="$set('confirmReset', true)">Restore defaults</x-ui.button>
                </div>
            @endif
        </form>
    </x-ui.card>

    <x-ui.modal model="confirmReset" title="Restore the defaults?">
        <p class="text-[15px]">Every setting in {{ strtolower($info[0]) }} goes back to how it was when the platform was installed{{ $group === 'branding' ? ', and uploaded pictures are removed' : '' }}. The change is recorded in the audit log.</p>
        <x-slot:footer>
            <x-ui.button variant="default" wire:click="$set('confirmReset', false)">Cancel</x-ui.button>
            <x-ui.button variant="destructive" wire:click="resetGroup">Restore defaults</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
