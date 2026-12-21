<div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[240px_minmax(0,1fr)]">
    <form class="grid gap-4 rounded border border-border bg-card p-[15px] shadow-panel lg:sticky lg:top-24" role="search" aria-label="{{ __('Filter listings') }}" wire:submit.prevent>
        <x-ui.field :label="__('Search')" for="m-q">
            <x-ui.input id="m-q" type="search" wire:model.live.debounce.400ms="q" :placeholder="__('e.g. cassiterite, excavator')" maxlength="80" />
        </x-ui.field>
        <x-ui.field :label="__('Type')" for="m-type">
            <x-ui.select id="m-type" wire:model.live="type" :options="['' => __('Any type')] + $types->all()" />
        </x-ui.field>
        <x-ui.field :label="__('Offered')" for="m-intent">
            <x-ui.select id="m-intent" wire:model.live="intent" :options="['' => __('Sale, lease or JV')] + $intents->all()" />
        </x-ui.field>
        <x-ui.field :label="__('Mineral')" for="m-mineral">
            <x-ui.select id="m-mineral" wire:model.live="mineral" :options="['' => __('Any mineral')] + $minerals->all()" />
        </x-ui.field>
        @if ($districts->isNotEmpty())
            <x-ui.field :label="__('District')" for="m-district">
                <x-ui.select id="m-district" wire:model.live="district" :options="['' => __('Anywhere in Uganda')] + $districts->all()" />
            </x-ui.field>
        @endif
        <fieldset>
            <legend class="text-[15px] font-semibold">{{ __('Includes') }}</legend>
            <div class="mt-2 grid gap-1.5 text-[15px]">
                @foreach (['' => 'Anything', 'report' => 'A report (PDF)', 'video' => 'A video'] as $v => $label)
                    <label class="flex cursor-pointer items-center gap-2"><input type="radio" value="{{ $v }}" wire:model.live="has" class="size-4 accent-link"> {{ $label }}</label>
                @endforeach
            </div>
        </fieldset>
        @if ($filtered) <x-ui.button variant="link" class="justify-self-start !px-0" wire:click="clear">{{ __('Clear filters') }}</x-ui.button> @endif
    </form>

    <div class="grid gap-4" aria-live="polite">
        @if ($live)
            <p class="text-sm text-muted-foreground" wire:loading.class="opacity-50">{{ trans_choice(':count listing|:count listings', $rows->total()) }}{{ $filtered ? ' match' : '' }}</p>
            @if ($rows->isEmpty())
                <div class="rounded border border-dashed border-border bg-card p-8 text-center">
                    <p class="font-semibold">{{ __('Nothing matches these filters.') }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ __('Try fewer filters, or') }} <a href="{{ route('book', ['service' => 'expert-sourcing']) }}">{{ __('tell us what you are looking for') }}</a> {{ __('and our team will look for it.') }}</p>
                </div>
            @else
                <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4" wire:loading.class="opacity-60">
                    @foreach ($rows as $l)
                        <x-apx.listing-card :listing="$l->card()" level="h2" wire:key="card-{{ $l->id }}" />
                    @endforeach
                </div>
                @if ($rows->hasPages()) <x-ui.pager :rows="$rows" :sizes="false" class="rounded border" /> @endif
            @endif
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-4">
                @foreach ($samples as $listing) <x-apx.listing-card :listing="$listing" level="h2" /> @endforeach
            </div>
            <x-apx.sample-notice>{{ __('Sample listings, shown until the first real listing is approved. The filters work on real listings.') }}</x-apx.sample-notice>
        @endif
    </div>
</div>
