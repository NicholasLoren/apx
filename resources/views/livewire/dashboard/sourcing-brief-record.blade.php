@php $closed = $b->status === 'closed'; @endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="grid gap-5">
        @error('brief') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
        @error('candidate') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror

        <x-ui.card :title="__('Shortlist')" flush>
            @forelse ($b->candidates as $c)
                <div wire:key="sc-{{ $c->id }}" class="grid gap-2 border-b border-border-soft px-[15px] py-4 last:border-0">
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <a href="{{ route('experts.show', $c->profile) }}" target="_blank" class="text-[17px] font-bold">{{ $c->profile->name }}</a>
                        <span class="text-sm text-muted-foreground">{{ $c->profile->headline }}</span>
                        <x-ui.badge :variant="['accepted' => 'success', 'rejected' => 'outline', 'pending' => 'primary'][$c->decision]" class="ml-auto">{{ __(App\Models\SourcingCandidate::DECISIONS[$c->decision]) }}</x-ui.badge>
                    </div>
                    @if ($c->note) <p class="text-[15px]"><span class="text-muted-foreground">{{ __('Why we suggest them:') }}</span> {{ $c->note }}</p> @endif
                    @if ($c->comment) <p class="text-[15px]"><span class="text-muted-foreground">{{ $team ? __('Client') : __('You') }}:</span> {{ $c->comment }}</p> @endif
                    @if ($c->order)
                        <p class="text-[15px]">{{ __('Hired:') }} <a href="{{ route('dashboard.service-orders.show', $c->order) }}" wire:navigate class="font-mono">{{ $c->order->reference }}</a></p>
                    @elseif (! $team && ! $closed)
                        <div class="grid gap-2">
                            <x-ui.field :label="__('Your comment')" for="cm-{{ $c->id }}" :error="$errors->first('comment.'.$c->id)"><x-ui.input id="cm-{{ $c->id }}" wire:model="comment.{{ $c->id }}" maxlength="1000" /></x-ui.field>
                            <div class="flex flex-wrap gap-2">
                                @if ($c->decision === 'accepted') <x-ui.button size="sm" wire:click="hire({{ $c->id }})">{{ __('Hire :name', ['name' => $c->profile->name]) }}</x-ui.button>
                                @else <x-ui.button size="sm" variant="default" wire:click="decide({{ $c->id }}, true)">{{ __('Accept') }}</x-ui.button> @endif
                                @if ($c->decision !== 'rejected') <x-ui.button size="sm" variant="ghost" wire:click="decide({{ $c->id }}, false)">{{ __('Not suitable') }}</x-ui.button> @endif
                            </div>
                        </div>
                    @elseif ($team && ! $closed)
                        <div><x-ui.button size="sm" variant="ghost-danger" wire:click="remove({{ $c->id }})">{{ __('Remove') }}</x-ui.button></div>
                    @endif
                </div>
            @empty
                <p class="px-[15px] py-4 text-sm text-muted-foreground">{{ __('No candidates yet.') }}</p>
            @endforelse
        </x-ui.card>

        @if ($team && ! $closed)
            <x-ui.card :title="__('Add a candidate')">
                <div class="grid gap-3">
                    <x-ui.field :label="__('Find a live profile')" for="sb-find"><x-ui.input id="sb-find" wire:model.live.debounce.300ms="find" :placeholder="__('Name or headline')" /></x-ui.field>
                    <x-ui.field :label="__('Why you suggest them')" for="sb-note"><x-ui.input id="sb-note" wire:model="note" maxlength="1000" /></x-ui.field>
                    @foreach ($matches as $p)
                        <div wire:key="pm-{{ $p->id }}" class="flex items-center gap-3 border-t border-border-soft pt-2">
                            <span class="min-w-0 flex-1"><b>{{ $p->name }}</b> <span class="text-sm text-muted-foreground">{{ $p->headline }}</span></span>
                            <x-ui.button size="sm" variant="default" wire:click="add({{ $p->id }})">{{ __('Add') }}</x-ui.button>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endif
    </div>

    <aside class="grid gap-5">
        <x-ui.card :title="__('Brief')">
            @if ($team && ! $closed)
                <form wire:submit="save" class="grid gap-3">
                    <x-ui.field :label="__('What they need')" for="sb-t" :error="$errors->first('title')"><x-ui.input id="sb-t" wire:model="title" maxlength="160" /></x-ui.field>
                    <x-ui.field :label="__('Brief')" for="sb-b" :error="$errors->first('brief')"><x-ui.textarea id="sb-b" wire:model="brief" rows="7" maxlength="5000" /></x-ui.field>
                    <x-ui.button type="submit" size="sm" variant="default">{{ __('Save') }}</x-ui.button>
                </form>
            @else
                <p class="whitespace-pre-line text-[15px]">{{ $b->brief }}</p>
            @endif
            <dl class="mt-4 grid grid-cols-[90px_1fr] gap-y-1.5 border-t border-border-soft pt-3 text-sm [&>dt]:text-muted-foreground">
                <dt>{{ __('Reference') }}</dt><dd class="font-mono">{{ $b->reference }}</dd>
                @if ($team) <dt>{{ __('Client') }}</dt><dd>{{ $b->client?->name ?? 'Deleted account' }}</dd> @endif
                <dt>{{ __('Status') }}</dt><dd>{{ __(App\Models\SourcingBrief::STATUSES[$b->status]) }}</dd>
                @if ($b->shared_at) <dt>{{ __('Shared') }}</dt><dd>{{ $b->shared_at->apxDate() }}</dd> @endif
            </dl>
            @unless ($closed)
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($team) <x-ui.button size="sm" wire:click="share">{{ $b->shared_at ? __('Tell the client it changed') : __('Share with the client') }}</x-ui.button> @endif
                    <x-ui.button size="sm" variant="ghost" wire:click="close" wire:confirm="Close this brief? Nobody can change it afterwards.">{{ __('Close the brief') }}</x-ui.button>
                </div>
            @endunless
            <p class="mt-3 text-[13px] text-muted-foreground">{{ __('This shortlist is private: only :value can see it.', ['value' => $team ? __('the client and our team') : 'you and our team']) }}</p>
        </x-ui.card>
    </aside>
</div>
