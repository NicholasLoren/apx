{{--
    APX UI · Row selection for data tables (WithDataTable::$selected).
    Header: <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
    Row:    <x-ui.dt-select :id="$row->id" :label="'Select '.$row->name" />
--}}
@props(['ids' => null, 'id' => null, 'selected' => [], 'label' => 'Select row'])

@if ($ids !== null)
    @php
        $ids = collect($ids)->map(fn ($i) => (int) $i)->all();
        $on = array_intersect($ids, array_map('intval', $selected));
        $all = $ids && count($on) === count($ids);
    @endphp
    <th scope="col" class="w-11 px-0 text-center" data-col-fixed>
        {{-- The label makes the whole cell the touch target (NFR-01). --}}
        <label class="flex min-h-11 cursor-pointer items-center justify-center">
            <input type="checkbox" class="size-[17px] cursor-pointer accent-primary" aria-label="{{ __('Select all on this page') }}"
                   wire:click="togglePage(@js($ids))" @checked($all) x-init="$el.indeterminate = @js(! $all && count($on) > 0)">
        </label>
    </th>
@else
    <td class="w-11 px-0 text-center">
        <label class="flex min-h-11 cursor-pointer items-center justify-center">
            <input type="checkbox" value="{{ $id }}" data-ck tabindex="-1" wire:model.live="selected" class="size-[17px] cursor-pointer accent-primary" aria-label="{{ $label }}">
        </label>
    </td>
@endif
