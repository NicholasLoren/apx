{{--
    APX · Hero search with suggestions. For now it searches the inventory in the
    browser (14 rows); with the atlas (P2) it becomes Livewire + Meilisearch (FR-131).
    Picking a result tells <x-apx.mineral-table> to show and highlight the row.
--}}
@props(['minerals'])

@php
    $index = collect($minerals)->map(fn ($m) => ['label' => $m['name'], 'kind' => 'Mineral', 'mineral' => $m['name']])
        ->concat(collect($minerals)->flatMap(fn ($m) => collect(explode(', ', $m['districts']))
            ->reject(fn ($d) => str_contains($d, 'more'))
            ->map(fn ($d) => ['label' => preg_replace('/ \(.*/', '', $d), 'kind' => 'District', 'mineral' => $m['name']])))
        ->unique('label')->values();
@endphp

<form role="search" aria-label="{{ __('Find a mineral') }}" autocomplete="off" class="relative"
      x-data="{
          q: '', open: false, active: -1, index: @js($index),
          get hits() { const v = this.q.trim().toLowerCase(); return v ? this.index.filter(i => i.label.toLowerCase().includes(v)).slice(0, 8) : [] },
          pick(hit) {
              if (!hit) { $shake($refs.group); $refs.q.focus(); return }
              this.q = hit.label; this.open = false;
              $dispatch('apx-find-mineral', { name: hit.mineral });
          },
      }"
      @submit.prevent="pick(hits[active >= 0 ? active : 0])"
      @click.outside="open = false" @keydown.escape="open = false">
    <label class="sr-only" for="hero-q">{{ __('Search minerals and districts') }}</label>
    <div x-ref="group" class="flex rounded border border-border bg-card shadow-inset focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20">
        <input id="hero-q" x-ref="q" type="search" x-model="q" @input="open = true; active = -1"
               @keydown.down.prevent="open = true; active = Math.min(active + 1, hits.length - 1)"
               @keydown.up.prevent="active = Math.max(active - 1, 0)"
               role="combobox" aria-controls="hero-q-list" aria-autocomplete="list"
               :aria-expanded="(open && q.length > 0).toString()" aria-expanded="false"
               :aria-activedescendant="active >= 0 ? 'hero-q-' + active : null"
               placeholder="{{ __('Try copper, Kasese or tin') }}"
               class="h-[52px] min-w-0 flex-1 bg-transparent px-3.5 text-base outline-none placeholder:text-muted-foreground">
        <x-ui.button type="submit" size="lg" class="rounded-l-none">{{ __('Search') }}</x-ui.button>
    </div>
    <ul id="hero-q-list" role="listbox" x-show="open && q.length > 0" x-cloak
        class="absolute inset-x-0 top-[calc(100%+4px)] z-30 m-0 max-h-80 list-none overflow-auto rounded border border-border bg-card py-1 shadow-menu">
        <template x-for="(hit, i) in hits" :key="hit.kind + hit.label">
            <li role="option" :id="'hero-q-' + i" :aria-selected="(i === active).toString()" @click="pick(hit)" @mouseenter="active = i"
                class="flex cursor-pointer justify-between gap-2.5 px-3.5 py-2 aria-selected:bg-card-head">
                <span x-text="hit.label"></span><small class="text-muted-foreground" x-text="hit.kind"></small>
            </li>
        </template>
        <li x-show="hits.length === 0" class="px-3.5 py-2 text-sm text-muted-foreground">{{ __('No matches yet. Try a mineral or a district.') }}</li>
    </ul>
</form>
