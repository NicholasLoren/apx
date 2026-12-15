{{--
    APX UI · View tabs on top of a data table, bound to a Livewire property (usually in the URL).
    A link to the trash can follow the views.
    <x-ui.dt-views model="status" :current="$status" :items="['all' => 'All', 'approved' => 'Live']" :counts="$counts" label="Listing views">
        <x-slot:after><a …>Trash</a></x-slot:after>
    </x-ui.dt-views>
--}}
@props(['model', 'current', 'items', 'counts' => [], 'label' => 'Views'])

<div class="apx-no-scrollbar flex overflow-x-auto" role="tablist" aria-label="{{ $label }}">
    @foreach ($items as $key => $text)
        <button type="button" role="tab" aria-selected="{{ (string) $current === (string) $key ? 'true' : 'false' }}" wire:click="$set('{{ $model }}', @js((string) $key))"
                class="relative -mb-px inline-flex h-11 flex-none cursor-pointer items-center gap-1.5 border-b-2 border-transparent px-2.5 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground aria-selected:border-primary aria-selected:text-foreground">
            {{ $text }}
            @isset($counts[$key]) <span class="font-mono text-xs font-normal text-muted-foreground">{{ $counts[$key] }}</span> @endisset
        </button>
    @endforeach
    {{ $after ?? '' }}
</div>
