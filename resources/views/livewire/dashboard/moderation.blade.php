@php
    use App\Enums\ListingStatus;
    use App\Livewire\Dashboard\Moderation;

    $ids = $queue->pluck('id')->values();
    $canUsers = auth()->user()->can('users.browse');
@endphp

<div x-data="{
        ids: @js($ids),
        cur: @js($current?->id),
        key(e) {
            if (e.ctrlKey || e.metaKey || e.altKey || e.repeat) return;
            if (e.target.closest('input, textarea, select, [contenteditable], [role=dialog]')) return;
            const k = e.key.toLowerCase(), i = this.ids.indexOf(this.cur);
            if (k === 'j' || k === 'k') {
                const next = this.ids[i + (k === 'j' ? 1 : -1)] ?? (i < 0 ? this.ids[0] : null);
                if (next) { e.preventDefault(); $wire.select(next) }
            }
            const btn = { a: 'mod-approve', c: 'mod-changes' }[k];
            if (btn && document.getElementById(btn)) { e.preventDefault(); document.getElementById(btn).click() }
        },
     }"
     x-effect="cur = @js($current?->id); ids = @js($ids)"
     @keydown.window="key($event)">
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <div class="grid items-start gap-[18px] xl:grid-cols-[minmax(0,370px)_minmax(0,1fr)]">
        {{-- Queue --}}
        <section class="rounded border border-border bg-card shadow-panel" aria-label="{{ __('Queue') }}">
            <div class="rounded-t border-b border-border bg-card-head px-2.5">
                <x-ui.dt-views model="status" :current="$status" :items="$tabs" :counts="$counts" :label="__('Moderation queue')" />
            </div>
            @if ($queue->isEmpty())
                <x-ui.empty icon="check" :title="$status === 'pending' ? __('The queue is empty') : __('Nothing here')">
                    @if ($status === 'pending') {{ __('New listings show here before they go live, oldest first.') }} @endif
                </x-ui.empty>
            @else
                <ul class="max-h-[320px] overflow-auto [scrollbar-width:thin] xl:max-h-[calc(100dvh-260px)]" role="listbox" aria-label="{{ __('Listings to review') }}">
                    @foreach ($queue as $l)
                        @php
                            $at = $status === 'pending' ? $l->submitted_at : $l->updated_at;
                            $late = $status === 'pending' && $at?->lt(now()->subDay());
                            $n = count(Moderation::flags($l));
                        @endphp
                        <li role="option" aria-selected="{{ $current?->id === $l->id ? 'true' : 'false' }}" wire:key="q-{{ $l->id }}" wire:click="select({{ $l->id }})"
                            class="flex cursor-pointer items-center gap-[11px] border-b border-border-soft px-[15px] py-[11px] last:border-0 hover:bg-card-head aria-selected:bg-primary/10 aria-selected:shadow-[inset_3px_0_0_var(--apx-cta)]">
                            <span class="block size-14 flex-none overflow-hidden rounded-sm bg-card-head">
                                @if ($cover = $l->getFirstMedia('images')) <img src="{{ $cover->getUrl('card') }}" alt="" class="size-full object-cover" loading="lazy"> @endif
                            </span>
                            <span class="min-w-0">
                                <b class="block truncate text-sm font-semibold">{{ $l->title }}</b>
                                <span class="mt-[3px] flex flex-wrap items-center gap-1.5 text-[13px] text-muted-foreground">
                                    <x-ui.badge :variant="$l->variant()">{{ $l->type?->name }}</x-ui.badge>
                                    {{ $l->district?->name ?? 'No district' }} ·
                                    <span @class(['font-semibold text-destructive' => $late])>{{ $at?->diffForHumans(short: true) }}</span>
                                    @if ($n) · <span class="font-semibold text-claim">{{ $n }} {{ $n === 1 ? 'flag' : 'flags' }}</span> @endif
                                </span>
                            </span>
                        </li>
                    @endforeach
                </ul>
                @if ($total > $queue->count())
                    <p class="border-t border-border px-[15px] py-2 text-[13px] text-muted-foreground">{{ __('Showing the first :count of :total.', ['count' => $queue->count(), 'total' => $total]) }}</p>
                @endif
            @endif
        </section>

        {{-- The listing --}}
        @if ($current)
            @php
                $images = $current->getMedia('images');
                $docs = $current->getMedia('documents');
                $video = $current->getFirstMedia('video');
                $model = $current->getFirstMedia('model');
                $specs = collect($current->details())->pluck('value', 'label');
                $verified = $current->owner?->hasVerifiedEmail();
            @endphp
            <section class="rounded border border-border bg-card shadow-panel" aria-labelledby="mod-title" wire:key="cur-{{ $current->id }}" x-data="{ checks: [] }">
                <header class="flex min-h-[46px] flex-wrap items-center gap-2.5 rounded-t border-b border-border bg-card-head px-[15px] py-2.5">
                    <h2 id="mod-title" class="text-base font-bold [font-stretch:100%]">{{ $current->title }}</h2>
                    <x-ui.badge :variant="$current->variant()">{{ $current->type?->name }}</x-ui.badge>
                    @unless ($pending) <x-ui.badge :variant="$current->status->badge()">{{ $current->status->label() }}</x-ui.badge> @endunless
                    <span class="flex-1"></span>
                    <a href="{{ route('dashboard.listings.show', $current) }}" class="font-mono text-[13px] text-muted-foreground">L-{{ $current->id }}</a>
                </header>

                @if ($images->isNotEmpty())
                    @php $side = $images->slice(1, 2); @endphp
                    <div @class(['grid h-[clamp(220px,30vw,380px)] gap-1.5 p-1.5', 'grid-cols-[2fr_1fr]' => $side->isNotEmpty()])>
                        <a href="{{ $images[0]->getUrl('large') }}" target="_blank" rel="noopener" class="block min-h-0 overflow-hidden rounded-sm bg-card-head">
                            <img src="{{ $images[0]->getUrl('large') }}" alt="{{ __('Main photo of :title', ['title' => $current->title]) }}" class="size-full object-cover">
                        </a>
                        @if ($side->isNotEmpty())
                            <div class="grid min-h-0 gap-1.5" style="grid-template-rows: repeat({{ $side->count() }}, minmax(0, 1fr))">
                                @foreach ($side as $img)
                                    <a href="{{ $img->getUrl('large') }}" target="_blank" rel="noopener" class="relative block min-h-0 overflow-hidden rounded-sm bg-card-head">
                                        <img src="{{ $img->getUrl('card') }}" alt="{{ __('Photo :value', ['value' => $loop->iteration + 1]) }}" class="size-full object-cover" loading="lazy">
                                        @if ($loop->last && $images->count() > 3)
                                            <span class="absolute inset-0 grid place-items-center bg-black/55 font-semibold text-white">{{ __('+:value more', ['value' => $images->count() - 3]) }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <p class="flex items-center gap-2 border-b border-border-soft px-[15px] py-3 text-sm text-muted-foreground"><x-ui.icon name="image-off" /> {{ __('No photos.') }}</p>
                @endif

                <dl class="grid border-t border-border-soft [grid-template-columns:repeat(auto-fit,minmax(min(190px,100%),1fr))]">
                    @foreach (array_filter([
                        [__('Price'), '<span class="font-mono">'.e($current->priceLabel()).'</span>'],
                        $specs->has('Quantity (tonnes)') ? [__('Quantity'), e($specs['Quantity (tonnes)']).' t'] : null,
                        $specs->has('Grade') ? [__('Grade'), e($specs['Grade'])] : null,
                        $specs->has('Area (hectares)') ? [__('Area'), e($specs['Area (hectares)']).' ha'] : null,
                        [__('District'), e($current->district?->name ?? 'Not given')],
                        [__('Seller'), $canUsers && $current->owner ? '<a href="'.e(route('dashboard.users.show', $current->owner_id)).'">'.e($current->owner->name).'</a>' : e($current->owner?->name ?? 'Removed')],
                        [__('Email'), $verified ? '<span class="rounded-sm bg-up px-1.5 py-0.5 text-xs font-bold text-up-foreground">Verified</span>' : '<span class="rounded-sm bg-destructive px-1.5 py-0.5 text-xs font-bold text-fill-foreground">Not verified</span>'],
                        [__('Submitted'), e($current->submitted_at?->apxDateTime() ?? 'Not yet')],
                    ]) as [$dt, $dd])
                        <div class="border-b border-border-soft px-[15px] py-[11px]">
                            <dt class="text-[13px] text-muted-foreground">{{ $dt }}</dt>
                            <dd class="mt-0.5 font-semibold [overflow-wrap:anywhere]">{!! $dd !!}</dd>
                        </div>
                    @endforeach
                    @foreach ($current->details() as $d)
                        @continue(in_array($d['label'], [__('Quantity (tonnes)'), __('Grade'), 'Area (hectares)'], true))
                        <div class="border-b border-border-soft px-[15px] py-[11px]">
                            <dt class="text-[13px] text-muted-foreground">{{ $d['label'] }}</dt>
                            <dd class="mt-0.5 font-semibold [overflow-wrap:anywhere]">{{ $d['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="grid gap-4 p-[15px]">
                    @error('listing') <x-ui.alert variant="danger" role="alert">{{ $message }}</x-ui.alert> @enderror
                    @if ($current->rejection_reason && ! $pending)
                        <x-ui.alert :variant="$current->status === ListingStatus::Approved ? 'info' : 'danger'" :title="__('Reason given:value', ['value' => $current->moderator ? ' by '.$current->moderator->name : ''])">{{ $current->rejection_reason }}</x-ui.alert>
                    @endif

                    @if ($flags)
                        <ul class="grid gap-1.5">
                            @foreach ($flags as $flag)
                                <li class="flex items-center gap-2 text-[15px] font-semibold text-claim"><x-ui.icon name="triangle-alert" class="size-4 flex-none" /> {{ $flag }}</li>
                            @endforeach
                        </ul>
                    @endif


                    @if ($pending)
                        <div>
                            <h3 class="text-[15px] font-bold [font-stretch:100%]">{{ __('Checks') }}</h3>
                            <ul class="mt-1">
                                <li class="flex items-center gap-2.5 border-b border-border-soft py-2 text-[15px]">
                                    <x-ui.icon :name="$verified ? 'check' : 'x'" class="size-[18px] flex-none {{ $verified ? 'text-up' : 'text-destructive' }}" />
                                    {{ __('Seller verified their email') }} <span class="ml-auto text-[13px] text-muted-foreground">{{ __('automatic') }}</span>
                                </li>
                                <li class="flex items-center gap-2.5 border-b border-border-soft py-2 text-[15px] text-muted-foreground">
                                    <x-ui.icon name="clock" class="size-[18px] flex-none" /> {{ __('Seller passed KYC') }} <span class="ml-auto text-[13px]">{{ __('comes with KYC checks (P3)') }}</span>
                                </li>
                                @foreach (array_filter([
                                    __('Photos show what the title says'),
                                    __('Price, quantity and grade make sense together'),
                                    in_array($current->type?->slug, ['mine', 'claim-or-property'], true) ? __('Licence number looks right') : null,
                                    __('No phone numbers, emails or links in the text'),
                                ]) as $i => $check)
                                    <li class="border-b border-border-soft last:border-0">
                                        <label class="flex cursor-pointer items-center gap-2.5 py-2 text-[15px]">
                                            <input type="checkbox" value="{{ $i }}" x-model="checks" class="size-[18px] flex-none accent-primary"> {{ $check }}
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-1.5 text-[13px] text-muted-foreground">{{ __('Your ticks are only a reminder for you; they are not saved.') }}</p>
                        </div>
                    @endif

                    @if ($deciding)
                        <form wire:submit="confirm" class="grid gap-3 rounded border border-border bg-muted p-3.5" x-init="$nextTick(() => $refs.reason.focus())">
                            <p class="text-sm font-semibold">{{ $deciding === 'takedown' ? __('Why are you taking it down?') : __('What should the seller change?') }}
                                <span class="font-normal text-muted-foreground">{{ __('The seller gets this by email:value', ['value' => $deciding === 'takedown' ? '.' : ' and can edit and send it again.']) }}</span></p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (App\Support\Lists\Lists::options('reasons') as $r)
                                    <button type="button" class="cursor-pointer rounded-full border border-border bg-card px-2.5 py-1 text-[13px] hover:border-ring"
                                            @click="$wire.reason = (($wire.reason || '').trim() ? $wire.reason.trim() + ' ' : '') + @js($r); $refs.reason.focus()">{{ $r }}</button>
                                @endforeach
                            </div>
                            <x-ui.field :label="__('Reason')" for="decide-reason" :error="$errors->first('reason')">
                                <x-ui.textarea id="decide-reason" x-ref="reason" wire:model="reason" rows="3" maxlength="1000" :invalid="$errors->has('reason')"
                                               @keydown.escape.stop="$wire.cancelDecision()" />
                            </x-ui.field>
                            <div class="flex gap-2">
                                <x-ui.button type="submit" size="sm" :variant="$deciding === 'takedown' ? 'destructive' : 'primary'">{{ $deciding === 'takedown' ? __('Take down') : __('Send to seller') }}</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" wire:click="cancelDecision">{{ __('Cancel') }}</x-ui.button>
                            </div>
                        </form>
                    @endif

                    <details class="group/desc" open>
                        <summary class="cursor-pointer text-sm font-semibold text-muted-foreground">{{ __('Description, minerals and files') }}</summary>
                        <p class="mt-2 text-[15px] whitespace-pre-line">{{ $current->body }}</p>
                        <p class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($current->intents() as $i) <x-ui.badge variant="outline">{{ $i->label() }}</x-ui.badge> @endforeach
                            @foreach ($current->minerals as $m) <x-ui.badge variant="outline">{{ $m->name }}</x-ui.badge> @endforeach
                        </p>
                        @if ($model)
                            <x-ui.model-viewer :src="$model->getUrl()" :label="$current->title" :size="$model->human_readable_size" :poster="$current->getFirstMedia('images')?->getUrl('card')" class="mt-3" />
                        @endif
                        @if ($docs->isNotEmpty() || $video)
                            <ul class="mt-3 space-y-1.5 text-[15px]">
                                @if ($video) <li><a href="{{ $video->getUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2"><x-ui.icon name="film" /> {{ __('Video (:human_readable_size)', ['human_readable_size' => $video->human_readable_size]) }}</a></li> @endif
                                @foreach ($docs as $doc)
                                    <li><a href="{{ route('listings.document', [$current->slug, $doc->uuid]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2"><x-ui.icon name="file-text" /> {{ __(':name.pdf', ['name' => $doc->name]) }}</a>
                                        @if ($doc->getCustomProperty('sensitive')) <x-ui.badge variant="outline">{{ __('Sensitive') }}</x-ui.badge> @endif</li>
                                @endforeach
                            </ul>
                        @endif
                    </details>
                </div>

                <footer class="flex flex-wrap items-center gap-2 rounded-b border-t border-border bg-card-head px-[15px] py-3">
                    @if ($mine)
                        <p class="text-sm text-muted-foreground">{{ __('Another moderator decides on your own listings.') }}</p>
                    @elseif ($pending)
                        <x-ui.button id="mod-approve" aria-keyshortcuts="A" class="bg-up text-up-foreground hover:bg-up hover:brightness-95" wire:click="approve({{ $current->id }})" wire:loading.attr="disabled">
                            <x-ui.icon name="check" /> {{ __('Approve') }}
                        </x-ui.button>
                        <x-ui.button id="mod-changes" aria-keyshortcuts="C" variant="default" wire:click="decide('reject')">{{ __('Ask for changes') }}</x-ui.button>
                    @elseif ($current->status === ListingStatus::Approved)
                        <x-ui.button variant="ghost-danger" class="border-destructive" wire:click="decide('takedown')"><x-ui.icon name="ban" /> {{ __('Take down') }}</x-ui.button>
                    @endif
                    <span class="flex-1"></span>
                    <x-ui.menu :label="__('More actions for :title', ['title' => $current->title])">
                        <x-ui.menu-item icon="arrow-right" :href="route('dashboard.listings.show', $current)">{{ __('Open the listing\'s page') }}</x-ui.menu-item>
                        @if ($current->isPublic()) <x-ui.menu-item icon="external-link" :href="route('marketplace.show', $current->slug)">{{ __('View public page') }}</x-ui.menu-item> @endif
                        @if ($canUsers && $current->owner) <x-ui.menu-item icon="user" :href="route('dashboard.users.show', $current->owner_id)">{{ __('Seller’s account') }}</x-ui.menu-item> @endif
                    </x-ui.menu>
                </footer>
            </section>
        @endif
    </div>
</div>
