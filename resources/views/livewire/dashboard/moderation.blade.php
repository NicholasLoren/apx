@php use App\Enums\ListingStatus; @endphp

<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.card flush>
        <div x-data="{ status: $wire.entangle('status').live }">
            <x-ui.tabs model="status" :selected="$status" :items="$tabs" :counts="$counts" label="Moderation queue" controls="mod-rows" class="border-b border-border px-[7px]" />
        </div>
        <div id="mod-rows" role="tabpanel">
            @if ($rows->isEmpty())
                <x-ui.empty icon="shield-check" :title="$status === 'pending' ? 'Nothing waiting' : 'No listings here'">
                    @if ($status === 'pending') Submitted listings land here, oldest first. @endif
                </x-ui.empty>
            @else
                <ul class="divide-y divide-border-soft">
                    @foreach ($rows as $l)
                        @php $cover = $l->getFirstMedia('images'); $late = $l->status === ListingStatus::Pending && $l->submitted_at?->lt(now()->subWeekday()); @endphp
                        <li wire:key="m-{{ $l->id }}">
                            <button type="button" wire:click="$set('viewing', {{ $l->id }})" class="flex w-full cursor-pointer items-center gap-4 px-[15px] py-3 text-left hover:bg-card-head">
                                <span class="block h-[60px] w-20 flex-none overflow-hidden rounded-sm bg-card-head">
                                    @if ($cover) <img src="{{ $cover->getUrl('card') }}" alt="" class="size-full object-cover" loading="lazy"> @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold text-link">{{ $l->title }}</span>
                                    <span class="block text-sm text-muted-foreground">{{ $l->type?->name }} in {{ $l->district?->name ?? 'no district' }}, by {{ $l->owner?->name }}</span>
                                </span>
                                <span class="hidden font-mono text-sm sm:block">{{ $l->priceLabel() }}</span>
                                <span @class(['w-28 text-right text-sm whitespace-nowrap', 'font-semibold text-destructive' => $late, 'text-muted-foreground' => ! $late])>
                                    {{ ($l->status === ListingStatus::Pending ? $l->submitted_at : $l->updated_at)?->diffForHumans(short: true) }}
                                    @if ($late) <span class="sr-only">(over a working day)</span> @endif
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <x-ui.pager :rows="$rows" :sizes="false" />
    </x-ui.card>

    <x-ui.drawer model="viewing" :title="$viewed?->title ?? 'Listing'" width="640px">
        @if ($viewed)
            @php $images = $viewed->getMedia('images'); @endphp
            <div class="grid gap-5">
                <p class="flex flex-wrap items-center gap-2">
                    <x-ui.badge :variant="$viewed->status->badge()">{{ $viewed->status->label() }}</x-ui.badge>
                    <x-ui.badge :variant="$viewed->variant()">{{ $viewed->type?->name }}</x-ui.badge>
                    @foreach ($viewed->intents() as $i) <x-ui.badge variant="outline">{{ $i->label() }}</x-ui.badge> @endforeach
                </p>
                @error('listing') <x-ui.alert variant="danger" role="alert">{{ $message }}</x-ui.alert> @enderror
                @if ($viewed->rejection_reason && $viewed->status !== ListingStatus::Pending)
                    <x-ui.alert :variant="$viewed->status === ListingStatus::Approved ? 'info' : 'danger'" title="Reason given{{ $viewed->moderator ? ' by '.$viewed->moderator->name : '' }}">{{ $viewed->rejection_reason }}</x-ui.alert>
                @endif

                @if ($images->isNotEmpty())
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($images as $img)
                            <a href="{{ $img->getUrl('large') }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-sm border border-border"><img src="{{ $img->getUrl('card') }}" alt="Photo {{ $loop->iteration }} of {{ $viewed->title }}" class="aspect-[4/3] w-full object-cover" loading="lazy"></a>
                        @endforeach
                    </div>
                @endif

                <dl class="grid grid-cols-[130px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                    <dt class="text-muted-foreground">Seller</dt>
                    <dd>{{ $viewed->owner?->name }}<br><a href="mailto:{{ $viewed->owner?->email }}">{{ $viewed->owner?->email }}</a>
                        @unless ($viewed->owner?->hasVerifiedEmail()) <x-ui.badge variant="outline">Email not verified</x-ui.badge> @endunless</dd>
                    <dt class="text-muted-foreground">Price</dt><dd class="font-mono">{{ $viewed->priceLabel() }}</dd>
                    <dt class="text-muted-foreground">District</dt><dd>{{ $viewed->district?->name ?? 'Not given' }}</dd>
                    @if ($viewed->minerals->isNotEmpty()) <dt class="text-muted-foreground">Minerals</dt><dd>{{ $viewed->minerals->pluck('name')->join(', ') }}</dd> @endif
                    @foreach ($viewed->details() as $d) <dt class="text-muted-foreground">{{ $d['label'] }}</dt><dd>{{ $d['value'] }}</dd> @endforeach
                    <dt class="text-muted-foreground">Submitted</dt><dd>{{ $viewed->submitted_at?->timezone('Africa/Kampala')->format('j M Y, H:i') ?? 'Not yet' }}</dd>
                </dl>

                <div>
                    <h3 class="text-[15px] font-semibold">Description</h3>
                    <p class="mt-1.5 text-[15px] whitespace-pre-line">{{ $viewed->body }}</p>
                </div>

                @php $docs = $viewed->getMedia('documents'); $video = $viewed->getFirstMedia('video'); @endphp
                @if ($docs->isNotEmpty() || $video)
                    <div>
                        <h3 class="text-[15px] font-semibold">Files</h3>
                        <ul class="mt-1.5 space-y-1.5 text-[15px]">
                            @if ($video) <li><a href="{{ $video->getUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2"><x-ui.icon name="film" /> Video ({{ $video->human_readable_size }})</a></li> @endif
                            @foreach ($docs as $doc)
                                <li><a href="{{ route('listings.document', [$viewed->slug, $doc->uuid]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2"><x-ui.icon name="file-text" /> {{ $doc->name }}.pdf</a>
                                    @if ($doc->getCustomProperty('sensitive')) <x-ui.badge variant="outline">Sensitive</x-ui.badge> @endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            <x-slot:footer>
                @if ($viewed->status === ListingStatus::Pending)
                    @if ($viewed->owner_id === auth()->id())
                        <p class="text-sm text-muted-foreground">Another moderator decides on your own listings.</p>
                    @else
                        <x-ui.button wire:click="approve({{ $viewed->id }})" wire:loading.attr="disabled"><x-ui.icon name="check" /> Approve and publish</x-ui.button>
                        <x-ui.button variant="default" wire:click="decide('reject')">Ask for changes</x-ui.button>
                    @endif
                @elseif ($viewed->status === ListingStatus::Approved)
                    <x-ui.button variant="default" :href="route('marketplace.show', $viewed->slug)" target="_blank">View public page</x-ui.button>
                    @unless ($viewed->owner_id === auth()->id())
                        <x-ui.button variant="ghost-danger" wire:click="decide('takedown')"><x-ui.icon name="ban" /> Take down</x-ui.button>
                    @endunless
                @endif
            </x-slot:footer>
        @endif
    </x-ui.drawer>

    <x-ui.modal model="deciding" :title="$deciding === 'takedown' ? 'Take down this listing' : 'Ask the seller for changes'">
        <form wire:submit="confirm" id="decide-form" class="grid gap-3">
            <p class="text-sm text-muted-foreground">
                @if ($deciding === 'takedown') The listing leaves the marketplace now. The seller gets this reason by email. @else The seller gets this reason by email and can edit and resubmit. @endif
            </p>
            <x-ui.field label="Reason" for="decide-reason" :error="$errors->first('reason')">
                <x-ui.textarea id="decide-reason" wire:model="reason" rows="4" maxlength="1000" :invalid="$errors->has('reason')" placeholder="{{ $deciding === 'takedown' ? 'e.g. The licence number does not match the DGSM register.' : 'e.g. Add a photo of the material itself and the assay date.' }}" />
            </x-ui.field>
        </form>
        <x-slot:footer>
            <x-ui.button type="submit" form="decide-form" :variant="$deciding === 'takedown' ? 'destructive' : 'primary'">{{ $deciding === 'takedown' ? 'Take down' : 'Send back' }}</x-ui.button>
            <x-ui.button variant="ghost" @click="open = null">Cancel</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
