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
        <input type="checkbox" class="size-[17px] cursor-pointer align-middle accent-primary" aria-label="Select all on this page"
               wire:click="togglePage(@js($ids))" @checked($all) x-init="$el.indeterminate = @js(! $all && count($on) > 0)">
    </th>
@else
    <td class="w-11 px-0 text-center">
        <input type="checkbox" value="{{ $id }}" data-ck tabindex="-1" wire:model.live="selected" class="size-[17px] cursor-pointer align-middle accent-primary" aria-label="{{ $label }}">
    </td>
@endif
