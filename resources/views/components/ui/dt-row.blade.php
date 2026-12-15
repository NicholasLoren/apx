{{--
    APX UI · Data table row. Focusable, so the row keys work (↑ ↓, Space, Enter, O, E, Del),
    and right-click shows the row's "…" menu with `title` as its heading.
    <x-ui.dt-row wire:key="l-{{ $l->id }}" :id="$l->id" :title="$l->title" :selected="$selected"> … </x-ui.dt-row>
--}}
@props(['id', 'title', 'selected' => []])

<tr {{ $attributes }} data-row="{{ $id }}" data-ctx="{{ $title }}" tabindex="0" aria-selected="{{ in_array($id, $selected) ? 'true' : 'false' }}">{{ $slot }}</tr>
