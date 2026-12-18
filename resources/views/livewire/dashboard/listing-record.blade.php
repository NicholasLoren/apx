@php
    use App\Enums\ListingStatus;
    $images = $listing->getMedia('images');
    $docs = $listing->getMedia('documents');
    $model = $listing->getFirstMedia('model');
    $dl = 'grid grid-cols-[150px_minmax(0,1fr)] gap-x-4 gap-y-3 text-[15px] max-sm:grid-cols-1 max-sm:gap-y-0.5 [&>dt]:text-muted-foreground max-sm:[&>dd]:mb-2.5';
    $editLabel = $listing->status->editable() ? 'Edit' : 'Change';
@endphp

<div>
    <x-ui.record :title="$listing->title" :sub="'L-'.$listing->id.' · '.($listing->district?->name ?? 'No district')" one="listing" :tabs="$tabs" :tab="$tab"
                 :position="$near ? [$near[0], $near[1]] : null"
                 :prev="$near && $near[2] ? route('dashboard.listings.show', $near[2]) : null" :next="$near && $near[3] ? route('dashboard.listings.show', $near[3]) : null">
        @if ($images->isNotEmpty())
            <x-slot:media>
                <img src="{{ $images->first()->getUrl('card') }}" alt="{{ $listing->title }}" class="aspect-[16/7] w-full object-cover">
            </x-slot:media>
        @endif
        <x-slot:labels>
            <x-ui.badge :variant="$listing->status->badge()">{{ $listing->status->label() }}</x-ui.badge>
            <x-ui.badge :variant="$listing->variant()">{{ $listing->type?->name }}</x-ui.badge>
        </x-slot:labels>
        <x-slot:actions>
            @if ($can['update']) <x-ui.button size="sm" variant="default" class="h-[38px]" href="{{ route('dashboard.listings.edit', $listing) }}"><x-ui.icon name="pencil" /> {{ $editLabel }}</x-ui.button> @endif
            @if ($can['moderate']) <x-ui.button size="sm" class="h-[38px]" href="{{ route('dashboard.moderation', ['l' => $listing->id, 'status' => $listing->status->value]) }}"><x-ui.icon name="shield-check" /> {{ $listing->status === ListingStatus::Pending ? 'Review' : 'Moderation' }}</x-ui.button> @endif
        </x-slot:actions>
        <x-slot:more>
            @if ($can['update']) <x-ui.menu-item icon="pencil" key="E" :href="route('dashboard.listings.edit', $listing)">{{ $editLabel }}</x-ui.menu-item> @endif
            @if ($listing->isPublic()) <x-ui.menu-item icon="external-link" :href="route('marketplace.show', $listing->slug)">View public page</x-ui.menu-item> @endif
            <x-ui.menu-item icon="link" :copy="$listing->isPublic() ? route('marketplace.show', $listing->slug) : route('dashboard.listings.show', $listing)">Copy link</x-ui.menu-item>
            @if ($can['delete'])
                <hr class="my-1.5 border-border-soft">
                <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash" wire:confirm="Move &quot;{{ $listing->title }}&quot; to the trash? It stops being public.">Move to trash</x-ui.menu-item>
            @endif
        </x-slot:more>

        @if ($tab === 'overview')
            @if ($listing->rejection_reason && in_array($listing->status, [ListingStatus::Rejected, ListingStatus::TakenDown], true))
                <x-ui.alert variant="danger" :title="$listing->status === ListingStatus::Rejected ? 'Moderators asked for changes' : 'Taken down'" class="mb-5">{{ $listing->rejection_reason }}</x-ui.alert>
            @endif
            @foreach ($flags as $flag)
                <p class="mb-2 flex items-center gap-2 text-[15px] text-claim"><x-ui.icon name="triangle-alert" class="size-4 flex-none" /> {{ $flag }}</p>
            @endforeach
            <dl class="{{ $dl }} @if ($flags) mt-4 @endif">
                <dt>Price</dt><dd class="font-mono">{{ $listing->priceLabel() }}</dd>
                @foreach ($listing->details() as $d) <dt>{{ $d['label'] }}</dt><dd>{{ $d['value'] }}</dd> @endforeach
                <dt>Minerals</dt><dd>{{ $listing->minerals->pluck('name')->implode(', ') ?: '—' }}</dd>
                <dt>District</dt><dd>{{ $listing->district?->name ?? '—' }}</dd>
                <dt>Offered</dt><dd>{{ collect($listing->intents())->map(fn ($i) => $i->label())->implode(', ') ?: '—' }}</dd>
            </dl>
            <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">Description</h2>
            <p class="mt-1.5 max-w-[75ch] text-[15px] whitespace-pre-line">{{ $listing->body }}</p>
            @if ($images->count() > 1)
                <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">Photos</h2>
                <ul class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] gap-2.5">
                    @foreach ($images as $img)
                        <li><a href="{{ $img->getUrl() }}" target="_blank" rel="noopener"><img src="{{ $img->getUrl('card') }}" alt="Photo {{ $loop->iteration }} of {{ $listing->title }}" class="aspect-[4/3] w-full rounded object-cover" loading="lazy"></a></li>
                    @endforeach
                </ul>
            @endif
            @if ($model)
                <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">3D model</h2>
                <x-ui.model-viewer :src="$model->getUrl()" :label="$listing->title" :size="$model->human_readable_size" :poster="$images->first()?->getUrl('card')" class="mt-2 max-w-[640px]" />
            @endif
            @if ($docs->isNotEmpty() && $can['update'])
                <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">Reports</h2>
                <ul class="mt-2 divide-y divide-border-soft rounded border border-border">
                    @foreach ($docs as $doc)
                        <li class="flex items-center gap-3 px-3 py-2.5 text-[15px]"><x-ui.icon name="file-text" class="text-muted-foreground" />
                            <span class="min-w-0 flex-1 truncate">{{ $doc->name }}.pdf <span class="text-sm text-muted-foreground">{{ $doc->human_readable_size }}</span></span>
                            @if ($doc->getCustomProperty('sensitive')) <x-ui.badge variant="outline">Sensitive</x-ui.badge> @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @elseif ($tab === 'enquiries')
            @forelse ($enquiries as $q)
                <div class="border-b border-border-soft py-3 last:border-0">
                    <p class="flex items-baseline gap-2 text-[15px]"><b class="font-semibold">{{ $q->name }}</b> <span class="ml-auto text-sm text-muted-foreground">{{ $q->created_at->diffForHumans(short: true) }}</span></p>
                    <p class="mt-1 max-w-[75ch] text-[15px] whitespace-pre-line">{{ $q->body }}</p>
                    <p class="mt-1 text-sm"><a href="mailto:{{ $q->email }}">{{ $q->email }}</a>@if ($q->phone) · <a href="tel:{{ $q->phone }}">{{ App\Support\Format::phone($q->phone) }}</a>@endif</p>
                </div>
            @empty
                <x-ui.empty icon="mail" title="No enquiries yet">Buyers' questions appear here and in the seller's email once the listing is live.</x-ui.empty>
            @endforelse
        @elseif ($tab === 'activity')
            @include('livewire.dashboard.partials.activity')
        @endif

        <x-slot:side>
            <x-ui.card title="Seller">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 flex-none place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground" aria-hidden="true">{{ $listing->owner?->initials() }}</span>
                    <span class="min-w-0">
                        @if ($can['seller']) <a href="{{ route('dashboard.users.show', $listing->owner) }}" wire:navigate class="block truncate font-semibold">{{ $listing->owner->name }}</a>
                        @else <b class="block truncate font-semibold">{{ $listing->owner?->name ?? 'Removed user' }}</b> @endif
                        <small class="block truncate text-[13px] text-muted-foreground">{{ $listing->owner?->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }} · {{ $listing->owner?->identity_verified_at ? 'identity verified' : 'identity not verified' }}</small>
                    </span>
                </div>
            </x-ui.card>
            <x-ui.card title="Checks">
                @include('partials.listing-checks', ['rows' => $vetting])
                @if ($can['moderate'])
                    @foreach ($checks as $c)
                        <div class="mt-2 border-t border-border-soft pt-2 text-sm" wire:key="lc-{{ $c->id }}">
                            <p><b>{{ App\Models\ListingCheck::KINDS[$c->kind] }}</b> {{ $c->byLine() }}@if ($c->reference) · ref {{ $c->reference }}@endif
                                @if ($c->withdrawn_at) <x-ui.badge variant="outline">Withdrawn</x-ui.badge> @elseif ($c->expired()) <x-ui.badge variant="outline">Expired</x-ui.badge> @endif</p>
                            <p class="text-muted-foreground">Recorded by {{ $c->recorder?->name ?? 'someone' }}@if ($c->note) · {{ $c->note }}@endif @if ($c->withdrawn_reason) · withdrawn: {{ $c->withdrawn_reason }}@endif</p>
                            @if (! $c->withdrawn_at)
                                <details class="mt-1"><summary class="cursor-pointer text-muted-foreground">Withdraw</summary>
                                    <div class="mt-2 grid gap-2">
                                        <x-ui.field label="Why" for="wr-{{ $c->id }}" :error="$errors->first('withdrawReason')"><x-ui.input id="wr-{{ $c->id }}" wire:model="withdrawReason" maxlength="1000" /></x-ui.field>
                                        <x-ui.button size="sm" variant="ghost-danger" wire:click="withdrawCheck({{ $c->id }})">Withdraw the check</x-ui.button>
                                    </div>
                                </details>
                            @endif
                        </div>
                    @endforeach
                    <details class="mt-3 border-t border-border-soft pt-3">
                        <summary class="cursor-pointer font-semibold">Record a check</summary>
                        <form wire:submit="recordCheck" class="mt-3 grid gap-3">
                            <x-ui.field label="Check" for="lc-kind" :error="$errors->first('checkKind')"><x-ui.select id="lc-kind" wire:model="checkKind" :options="array_intersect_key(App\Models\ListingCheck::KINDS, array_flip(App\Models\ListingCheck::RECORDED))" /></x-ui.field>
                            <x-ui.field label="Made by" for="lc-by"><x-ui.select id="lc-by" wire:model.live="checkedBy" :options="App\Models\ListingCheck::BY" /></x-ui.field>
                            @if ($checkedBy !== 'apxtract')
                                <x-ui.field label="Name" for="lc-name" :error="$errors->first('checkerName')"><x-ui.input id="lc-name" wire:model="checkerName" maxlength="160" placeholder="SGS Kampala" /></x-ui.field>
                            @endif
                            <x-ui.field label="Reference" for="lc-ref"><x-ui.input id="lc-ref" wire:model="reference" maxlength="120" placeholder="Certificate or licence number" /></x-ui.field>
                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.field label="Date" for="lc-on" :error="$errors->first('checkedOn')"><x-ui.input id="lc-on" type="date" wire:model="checkedOn" max="{{ today()->toDateString() }}" /></x-ui.field>
                                <x-ui.field label="Expires" for="lc-exp" :error="$errors->first('expiresOn')"><x-ui.input id="lc-exp" type="date" wire:model="expiresOn" /></x-ui.field>
                            </div>
                            <x-ui.field label="Note" for="lc-note"><x-ui.input id="lc-note" wire:model="note" maxlength="1000" /></x-ui.field>
                            <x-ui.button type="submit" size="sm">Record</x-ui.button>
                        </form>
                    </details>
                @endif
            </x-ui.card>
            <x-ui.card title="Record">
                <dl class="grid grid-cols-[100px_1fr] gap-y-2 text-sm [&>dt]:text-muted-foreground">
                    <dt>Created</dt><dd>{{ $listing->created_at->apxDate() }}</dd>
                    <dt>Updated</dt><dd>{{ $listing->updated_at->diffForHumans() }}</dd>
                    @if ($listing->submitted_at) <dt>Submitted</dt><dd>{{ $listing->submitted_at->apxDate() }}</dd> @endif
                    @if ($listing->published_at) <dt>Live since</dt><dd>{{ $listing->published_at->apxDate() }}</dd> @endif
                    @if ($listing->moderator) <dt>Moderated by</dt><dd>{{ $listing->moderator->name }}</dd> @endif
                    @if ($can['update']) <dt>Enquiries</dt><dd class="font-mono">{{ $enquiries->count() }}</dd> @endif
                    <dt>Deleted</dt><dd>No. Deleting keeps it in the trash for {{ setting('retention.trash_days') }} days.</dd>
                </dl>
            </x-ui.card>
        </x-slot:side>
    </x-ui.record>
</div>
