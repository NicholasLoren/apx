<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
    <div class="grid gap-4">@include('livewire.dashboard.partials.settings-nav', ['lists' => true, 'group' => null])</div>

    <x-ui.card wire:key="list-{{ $list }}">
        @unless ($canEdit)
            <x-ui.alert variant="info" class="mb-4">{{ __('You can see these lists. Changing them needs the permission “:value”.', ['value' => App\Enums\Permission::SettingsLists->label()]) }}</x-ui.alert>
        @endunless

        <x-ui.table :caption="$info[0]" min="560px" class="rounded border border-border">
            <x-slot:head>
                <x-ui.th class="w-24"><span class="sr-only">{{ __('Order') }}</span></x-ui.th>
                <x-ui.th>{{ $typed ? __('Label') : __('Name') }}</x-ui.th>
                @if ($typed) <x-ui.th class="w-28">{{ __('Short form') }}</x-ui.th> @endif
                @if ($list !== 'reasons') <x-ui.th class="w-28">{{ __('Used by') }}</x-ui.th> @endif
                <x-ui.th class="w-44"><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
            </x-slot:head>
            @forelse ($rows as $row)
                @php
                    $used = $usage[$row->id] ?? 0;
                    $fid = 'list-name-'.$row->id;
                @endphp
                <tr wire:key="row-{{ $list }}-{{ $row->id }}" @class(['text-muted-foreground' => $row->hidden])>
                    <td class="px-3 py-1.5">
                        @if ($canEdit)
                            <div class="flex">
                                <x-ui.button size="icon" variant="ghost" wire:click="move({{ $row->id }}, -1)" :disabled="$loop->first" :aria-label="__('Move :name up', ['name' => $row->name])"><x-ui.icon name="arrow-up" /></x-ui.button>
                                <x-ui.button size="icon" variant="ghost" wire:click="move({{ $row->id }}, 1)" :disabled="$loop->last" :aria-label="__('Move :name down', ['name' => $row->name])"><x-ui.icon name="arrow-down" /></x-ui.button>
                            </div>
                        @else
                            <span class="px-2 font-mono text-sm">{{ $loop->iteration }}</span>
                        @endif
                    </td>
                    <td class="px-3 py-1.5">
                        <label for="{{ $fid }}" class="sr-only">{{ $typed ? __('Label') : __('Name') }}</label>
                        <div class="flex items-center gap-2">
                            <x-ui.input id="{{ $fid }}" wire:model.live.blur="names.{{ $row->id }}" :maxlength="$list === 'reasons' ? 255 : 100" :disabled="! $canEdit"
                                        :invalid="$errors->has('names.'.$row->id)" aria-describedby="{{ $fid }}-error" class="min-w-0" />
                            @if ($row->hidden) <x-ui.badge variant="outline" class="flex-none">{{ __('Hidden') }}</x-ui.badge> @endif
                        </div>
                        @error('names.'.$row->id) <p id="{{ $fid }}-error" class="mt-1 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                    </td>
                    @if ($typed) <td class="px-3 py-1.5 font-mono text-sm">/{{ $row->slug }}</td> @endif
                    @if ($list !== 'reasons') <td class="px-3 py-1.5 text-sm">{{ $used ? App\Support\Format::number($used).' '.Str::plural('record', $used) : __('Not used') }}</td> @endif
                    <td class="px-3 py-1.5">
                        @if ($canEdit)
                            <div class="flex justify-end gap-1">
                                <x-ui.button size="sm" variant="ghost" wire:click="toggleHidden({{ $row->id }})">
                                    <x-ui.icon :name="$row->hidden ? 'eye' : 'eye-off'" /> {{ $row->hidden ? __('Show') : __('Hide') }}
                                </x-ui.button>
                                <x-ui.button size="sm" variant="ghost-danger" wire:click="remove({{ $row->id }})" :disabled="$used > 0"
                                             :title="$used ? __('Records use it. Hide it instead.') : null" :aria-label="__('Remove :name', ['name' => $row->name])"
                                             wire:confirm="Remove “{{ $row->name }}” from {{ strtolower($info[0]) }}? Nothing uses it.">
                                    <x-ui.icon name="trash-2" />
                                </x-ui.button>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-3 py-4 text-sm text-muted-foreground">{{ __('The list is empty.') }}</td></tr>
            @endforelse
        </x-ui.table>
        <p class="mt-2 text-sm text-muted-foreground">{{ __('Names save when you leave the box. Hidden values leave the dropdowns; records that use them keep them.') }}</p>

        @if ($canEdit)
            <form wire:submit="add" class="mt-6 grid gap-3 border-t border-border pt-5" novalidate>
                <h3 class="font-semibold">{{ __('Add a value') }}</h3>
                <div class="flex flex-wrap items-start gap-3">
                    @if ($typed)
                        <x-ui.field :label="__('Short form')" for="list-new-slug" :error="$errors->first('newSlug')" :hint="__('After the price: t, kg, oz.')" class="w-40">
                            <x-ui.input id="list-new-slug" wire:model="newSlug" maxlength="20" class="font-mono" :invalid="$errors->has('newSlug')" />
                        </x-ui.field>
                    @endif
                    <x-ui.field :label="$typed ? __('Label') : __('Name')" for="list-new-name" :error="$errors->first('newName')" class="min-w-60 flex-1"
                                :hint="$typed ? __('In the dropdown: per tonne.') : null">
                        <x-ui.input id="list-new-name" wire:model="newName" :maxlength="$list === 'reasons' ? 255 : 100" :invalid="$errors->has('newName')" />
                    </x-ui.field>
                    <x-ui.button type="submit" class="mt-7" wire:loading.attr="disabled" wire:target="add"><x-ui.icon name="plus" /> {{ __('Add') }}</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
</div>
