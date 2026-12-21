<x-layouts::dashboard :title="__('Listing moderation')" :crumbs="[__('Work') => null, __('Listing moderation') => null]"
    :lead="__('Nothing goes live until someone approves it. Oldest first; aim for one working day.')">
    <x-slot:actions>
        <p class="hidden flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground lg:flex" aria-label="{{ __('Keyboard shortcuts') }}">
            @foreach ([['J', 'K', 'move'], ['A', null, 'approve'], ['C', null, 'ask for changes']] as [$a, $b, $what])
                <span><kbd class="rounded-sm border border-b-2 border-border bg-card px-1.5 font-mono">{{ $a }}</kbd>@if ($b) <kbd class="rounded-sm border border-b-2 border-border bg-card px-1.5 font-mono">{{ $b }}</kbd>@endif {{ $what }}</span>
            @endforeach
        </p>
    </x-slot:actions>
    <livewire:dashboard.moderation />
</x-layouts::dashboard>
