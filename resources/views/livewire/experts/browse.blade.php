<div class="mx-auto grid max-w-[1240px] gap-4 px-[max(16px,3vw)] pb-12">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.3fr)_repeat(4,minmax(0,1fr))] lg:items-end">
        <x-ui.search id="ex-q" :label="__('Search experts')" wire:model.live.debounce.300ms="search" />
        <x-ui.field :label="__('Discipline')" for="ex-cat"><x-ui.select id="ex-cat" wire:model.live="category" :options="['' => __('Any discipline')] + $categories" /></x-ui.field>
        <x-ui.field :label="__('Commodity')" for="ex-min"><x-ui.select id="ex-min" wire:model.live="mineral" :options="['' => __('Any commodity')] + $minerals" /></x-ui.field>
        <x-ui.field :label="__('District')" for="ex-dis"><x-ui.select id="ex-dis" wire:model.live="district" :options="['' => __('Anywhere')] + $districts" /></x-ui.field>
        <x-ui.field :label="__('Experience')" for="ex-exp"><x-ui.select id="ex-exp" wire:model.live="experience" :options="App\Livewire\Experts\Browse::EXPERIENCE" /></x-ui.field>
    </div>
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
        <div class="flex gap-1 rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Show') }}">
            @foreach (['' => 'Everyone', 'individual' => 'Professionals', 'company' => 'Companies'] as $key => $label)
                <button type="button" wire:click="$set('kind', '{{ $key }}')" aria-pressed="{{ $kind === $key ? 'true' : 'false' }}"
                        class="min-h-9 pointer-coarse:min-h-11 cursor-pointer rounded-[3px] px-3 text-sm font-semibold text-muted-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">{{ $label }}</button>
            @endforeach
        </div>
        <x-ui.checkbox id="ex-avail" wire:model.live="available" :label="__('Taking new work now')" />
        <x-ui.button variant="ghost" size="sm" wire:click="clear" class="ml-auto">{{ __('Clear') }}</x-ui.button>
    </div>

    <p class="text-sm text-muted-foreground" aria-live="polite">{{ $profiles->total() }} {{ Str::plural('profile', $profiles->total()) }}</p>

    @if ($profiles->isEmpty())
        <x-ui.empty icon="users" :title="__('No experts match')">{{ __('Try fewer filters, or') }} <a href="{{ route('book', ['service' => 'expert-sourcing']) }}">{{ __('ask us to find one') }}</a>.</x-ui.empty>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" wire:loading.class="opacity-60">
            @foreach ($profiles as $p)
                <x-apx.expert-card :profile="$p" wire:key="p-{{ $p->id }}" />
            @endforeach
        </div>
    @endif
    @if ($profiles->hasPages()) <x-ui.pager :rows="$profiles" :sizes="false" /> @endif
</div>
