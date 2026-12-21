<div class="grid items-start gap-6 {{ $team ? 'lg:grid-cols-[minmax(0,1fr)_360px]' : '' }}">
    <div class="grid gap-4">
        <div class="flex w-fit gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['open' => 'Open', 'closed' => 'Closed'] as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
            @endforeach
        </div>
        <div class="overflow-hidden rounded border border-border bg-card shadow-panel">
            @forelse ($rows as $b)
                <a href="{{ route('dashboard.sourcing.show', $b) }}" wire:navigate wire:key="sb-{{ $b->id }}"
                   class="grid gap-1 border-b border-border-soft px-[15px] py-3 text-foreground last:border-0 hover:bg-card-head hover:no-underline sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                    <span class="min-w-0">
                        <b class="block truncate">{{ $b->title }}</b>
                        <span class="mt-0.5 block text-[13px] text-muted-foreground"><span class="font-mono">{{ $b->reference }}</span>@if ($team) · {{ $b->client?->name ?? 'Deleted account' }}@endif · {{ $b->candidates_count }} {{ Str::plural('candidate', $b->candidates_count) }}</span>
                    </span>
                    <x-ui.badge :variant="$b->status === 'shared' ? 'primary' : 'outline'" class="w-fit">{{ __(App\Models\SourcingBrief::STATUSES[$b->status]) }}</x-ui.badge>
                </a>
            @empty
                <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('No briefs here.') }}</p>
            @endforelse
        </div>
    </div>

    @if ($team)
        <x-ui.card :title="__('New brief')">
            <form wire:submit="create" class="grid gap-4">
                <x-ui.field :label="__('Client\'s email')" for="sb-email" :error="$errors->first('clientEmail')" :hint="__('They need an account. Only they will see the shortlist.')">
                    <x-ui.input id="sb-email" type="email" wire:model="clientEmail" />
                </x-ui.field>
                <x-ui.field :label="__('What they need')" for="sb-title" :error="$errors->first('title')"><x-ui.input id="sb-title" wire:model="title" maxlength="160" :placeholder="__('Resource geologist for a gold JORC estimate')" /></x-ui.field>
                <x-ui.field :label="__('Brief')" for="sb-brief" :error="$errors->first('brief')" :hint="__('Scope, location, timing, budget, must-haves.')">
                    <x-ui.textarea id="sb-brief" wire:model="brief" rows="6" maxlength="5000" />
                </x-ui.field>
                <x-ui.button type="submit">{{ __('Create the brief') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
