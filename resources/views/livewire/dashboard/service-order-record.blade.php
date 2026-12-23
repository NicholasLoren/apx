@php
    use App\Enums\ServiceOrderStatus as S;
    $status = $order->status;
    $err = fn ($k) => $errors->first($k);
    $me = auth()->id();
    $step = array_search($status, S::path(), true);
    $fileUrl = fn ($file) => route('dashboard.service-orders.file', [$order, $file->uuid]);
@endphp

<div class="grid gap-5">
    <header class="grid gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $order->title }}</h1>
            <x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
        </div>
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span>{{ __('Order') }} <b class="font-mono text-foreground">{{ $order->reference }}</b></span>
            <span>{{ $order->typeLabel() }}</span>
            <span>{{ __('Opened :apx_date', ['apx_date' => $order->created_at->apxDate()]) }}</span>
            @if ($order->revisions) <span>{{ $order->revisions }} {{ Str::plural('revision', $order->revisions) }}</span> @endif
            @if ($order->profile?->isPublic()) <a href="{{ route('experts.show', $order->profile) }}">{{ __(':name\'s profile', ['name' => $order->profile->name]) }}</a> @endif
            @if ($team && $order->consultation) <a href="{{ route('dashboard.consultations.show', $order->consultation) }}">{{ __('Consultation #:id', ['id' => $order->consultation->id]) }}</a> @endif
        </p>
        @if ($step !== false)
            <ol class="flex flex-wrap gap-x-1 gap-y-2 text-[13px]" aria-label="{{ __('Steps') }}">
                @foreach (S::path() as $i => $s)
                    <li class="flex items-center gap-1" @if ($i === $step) aria-current="step" @endif>
                        <span @class(['inline-flex h-7 items-center gap-1.5 rounded-full border px-3', 'border-link bg-link/10 font-semibold text-foreground' => $i === $step, 'border-border-soft text-muted-foreground' => $i !== $step])>
                            @if ($i < $step) <x-ui.icon name="check" class="size-3.5 text-up" /> @endif {{ $s->label() }}
                        </span>
                        @unless ($loop->last) <x-ui.icon name="chevron-right" class="size-3.5 text-muted-foreground" /> @endunless
                    </li>
                @endforeach
            </ol>
        @elseif ($status === S::InRevision)
            <x-ui.alert variant="warning">{{ __('The client asked for changes. Deliver again when ready.') }}</x-ui.alert>
        @endif
        @error('status') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
    </header>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="grid min-w-0 gap-5">
            <x-ui.card :title="__('What is asked')">
                <p class="whitespace-pre-line">{{ $order->requirements ?: __('No details yet.') }}</p>
                @if ($order->package)
                    <p class="mt-3 text-sm text-muted-foreground">{{ __('Package: :value, :title (:price_label)', ['value' => $order->package->service?->name, 'title' => $order->package->title, 'price_label' => $order->package->priceLabel()]) }}</p>
                @endif
            </x-ui.card>

            @if ($order->hasWorkspace())
                <livewire:dashboard.pm-workspace :order-id="$order->id" :key="'pm-'.$order->id" />
            @endif

            {{-- Timeline --}}
            <section aria-labelledby="tl-h" class="rounded border border-border bg-card shadow-panel">
                <div class="flex items-center justify-between gap-3 rounded-t border-b border-border bg-card-head px-[15px] py-2.5">
                    <h2 id="tl-h" class="font-bold">{{ __('Timeline') }}</h2>
                    <span class="text-[13px] text-muted-foreground">{{ __('Seen by :value:value2 and :value3 staff', ['value' => $order->client?->name ?? 'the client', 'value2' => $order->assignee ? ', '.$order->assignee->name : '', 'value3' => config('app.name')]) }}</span>
                </div>
                <ol class="grid gap-3 px-[15px] py-4">
                    @foreach ($order->events as $e)
                        @php $mine = $e->user_id === $me; @endphp
                        <li wire:key="e-{{ $e->id }}" @class(['flex', 'justify-end' => $mine && $e->kind === 'message', 'justify-center' => $e->kind === 'step'])>
                            @if ($e->kind === 'step')
                                <p class="max-w-[90%] rounded border border-border-soft bg-card-head px-3 py-2 text-center text-[13px] text-muted-foreground">
                                    <x-ui.icon name="info" class="mr-1 inline size-3.5" /> {{ $e->body }}
                                    <span class="mt-0.5 block text-xs">{{ $e->created_at->apxDateTime() }}</span>
                                </p>
                            @else
                                <div @class([
                                    'w-full rounded px-3 py-2 text-[15px]',
                                    'max-w-[85%]' => $e->kind === 'message',
                                    'bg-link/10' => $mine && $e->kind === 'message',
                                    'border border-border-soft bg-card-head' => ! $mine && $e->kind === 'message',
                                    'border-2 border-up/50 bg-up/5' => $e->kind === 'delivery',
                                    'border-2 border-claim/50 bg-claim/5' => $e->kind === 'revision',
                                    'border-2 border-destructive/50 bg-destructive/5' => $e->kind === 'dispute',
                                ])>
                                    <p class="text-[13px] font-semibold">
                                        @if ($e->kind === 'delivery') <x-ui.icon name="package-check" class="inline size-4" /> {{ __('Delivery ·') }}
                                        @elseif ($e->kind === 'revision') <x-ui.icon name="rotate-ccw" class="inline size-4" /> {{ __('Changes asked ·') }}
                                        @elseif ($e->kind === 'dispute') <x-ui.icon name="scale" class="inline size-4" /> {{ __('Dispute ·') }} @endif
                                        {{ $mine ? __('You') : ($e->user?->name ?? 'Deleted account') }}
                                        <span class="font-normal text-muted-foreground">· {{ $e->created_at->apxDateTime() }}</span>
                                    </p>
                                    <p class="mt-1 whitespace-pre-line break-words">{{ $e->body }}</p>
                                    @foreach ($e->media as $file)
                                        <a href="{{ $fileUrl($file) }}" class="mt-2 flex items-center gap-2 text-sm"><x-ui.icon name="file-text" /> {{ $file->name }}.{{ $file->extension }} <span class="text-muted-foreground">{{ $file->human_readable_size }}</span></a>
                                    @endforeach
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($status->open() && ($role || $team))
                    <form wire:submit="send" class="grid gap-2 border-t border-border px-[15px] py-3">
                        <label for="so-body" class="sr-only">{{ __('Message') }}</label>
                        <x-ui.textarea id="so-body" wire:model="body" rows="2" maxlength="4000" :placeholder="__('Write a message')" />
                        @error('body') <p class="text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="file" multiple wire:model="files" aria-label="{{ __('Attach files') }}" class="min-w-0 flex-1 text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-1.5 file:font-semibold">
                            <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon name="send" /> {{ __('Send') }}</x-ui.button>
                        </div>
                        @if ($err('files') || $err('files.0')) <p class="text-sm font-semibold text-destructive">{{ $err('files') ?: $err('files.0') }}</p> @endif
                    </form>
                @endif
            </section>
        </div>

        <aside class="grid gap-4 lg:sticky lg:top-20">
            <x-ui.card :title="__('Order')">
                <dl class="grid grid-cols-[110px_1fr] gap-x-3 gap-y-2 text-[15px]">
                    <dt class="text-muted-foreground">{{ __('Client') }}</dt><dd>{{ $order->client?->name ?? 'Deleted account' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Delivered by') }}</dt><dd>{{ $order->assignee?->name ?? 'Not assigned yet' }}</dd>
                    <dt class="text-muted-foreground">{{ __('Price') }}</dt><dd class="font-mono">{{ $order->priceLabel() ?? 'To be quoted' }}</dd>
                    @if (($c = $order->commission) && $c['minor'] > 0 && ($order->client_id === auth()->id() || $order->assignee_id === auth()->id() || auth()->user()->can('finance.view')))
                        <dt class="text-muted-foreground">{{ __('Commission') }}</dt>
                        <dd>{{ App\Support\Finance\Commission::describe($c) }}:
                            <span class="font-mono">{{ App\Support\Format::money($c['minor'], $order->currency) }}</span>
                            <span class="block text-sm text-muted-foreground">
                                @if ($order->client_id !== auth()->id()) {{ __('The provider receives :net.', ['net' => App\Support\Format::money($c['base_minor'] - $c['seller_minor'], $order->currency)]) }} @endif
                                @if ($order->assignee_id !== auth()->id() && $c['buyer_minor'] > 0) {{ __('The client pays :total.', ['total' => App\Support\Format::money($c['base_minor'] + $c['buyer_minor'], $order->currency)]) }} @endif
                            </span></dd>
                    @endif
                    <dt class="text-muted-foreground">{{ __('Due') }}</dt><dd>{{ $order->due_on?->apxDate() ?? 'Not set' }}</dd>
                </dl>
            </x-ui.card>

            {{-- FR-81: invoices --}}
            @if ($invoices->isNotEmpty() || $canInvoice)
                <x-ui.card :title="__('Invoices')">
                    @foreach ($invoices as $inv)
                        <p class="text-[15px]"><a href="{{ route('dashboard.invoices.show', $inv) }}" wire:navigate class="font-mono">{{ $inv->number }}</a> · {{ $inv->money($inv->total_minor) }} · {{ $inv->overdue() ? __('Overdue') : __(App\Models\Invoice::STATUSES[$inv->status]) }}</p>
                    @endforeach
                    @if ($canInvoice) <x-ui.button size="sm" variant="default" class="mt-2" :href="route('dashboard.service-orders.invoice', $order)"><x-ui.icon name="receipt" /> {{ __('Issue an invoice') }}</x-ui.button> @endif
                </x-ui.card>
            @endif

            {{-- FR-72: disputes --}}
            @if ($order->disputed_at)
                <x-ui.card :title="__('Dispute')">
                    <p class="text-[15px]"><b>{{ __('Opened :apx_date', ['apx_date' => $order->disputed_at->apxDate()]) }}</b>. {{ $order->dispute_reason }}</p>
                    @if ($order->dispute_settled_at)
                        <p class="mt-3 border-t border-border-soft pt-3 text-[15px]"><b>{{ __(App\Models\ServiceOrder::DISPUTE_OUTCOMES[$order->dispute_outcome]) }}</b>@if ($order->dispute_refund_minor) <span class="font-mono">({{ $order->currency }} {{ number_format($order->dispute_refund_minor / 10 ** (App\Models\Listing::CURRENCIES[$order->currency] ?? 2), App\Models\Listing::CURRENCIES[$order->currency] ?? 2) }})</span>@endif, {{ $order->dispute_settled_at->apxDate() }}. {{ $order->dispute_decision }}</p>
                    @elseif ($canSettle)
                        <form wire:submit="settle" class="mt-3 grid gap-3 border-t border-border-soft pt-3">
                            <x-ui.field :label="__('Outcome')" for="dp-out" :error="$errors->first('outcome')"><x-ui.select id="dp-out" wire:model.live="outcome" :options="['' => __('Choose')] + App\Models\ServiceOrder::DISPUTE_OUTCOMES" /></x-ui.field>
                            @if ($outcome === 'part-refund')
                                <x-ui.field :label="__('Refund')" for="dp-ref" :error="$errors->first('refund')"><x-ui.money-input id="dp-ref" wire:model="refund" :currency="$order->currency ?? 'USD'" /></x-ui.field>
                            @endif
                            <x-ui.field :label="__('Decision (both sides see it)')" for="dp-dec" :error="$errors->first('decision')"><x-ui.textarea id="dp-dec" wire:model="decision" rows="3" maxlength="4000" /></x-ui.field>
                            <x-ui.button type="submit" size="sm">{{ __('Settle the dispute') }}</x-ui.button>
                        </form>
                    @else
                        <p class="mt-2 text-sm text-muted-foreground">{{ __('Our team is looking at it. The order cannot be closed until it is settled.') }}</p>
                    @endif
                </x-ui.card>
            @elseif ($canDispute)
                <details class="rounded border border-border bg-card p-[15px] shadow-panel">
                    <summary class="cursor-pointer font-semibold">{{ __('Something wrong? Open a dispute') }}</summary>
                    <form wire:submit="dispute" class="mt-3 grid gap-3">
                        <p class="text-sm text-muted-foreground">{{ __('Try a message first. A dispute brings in our team, who decide on a refund, part refund or none.') }}</p>
                        <x-ui.field :label="__('What went wrong')" for="dp-r" :error="$errors->first('disputeReason')"><x-ui.textarea id="dp-r" wire:model="disputeReason" rows="4" maxlength="4000" /></x-ui.field>
                        <x-ui.field :label="__('Evidence (optional)')" for="dp-f" :error="$errors->first('disputeFiles') ?: $errors->first('disputeFiles.*')"><input id="dp-f" type="file" multiple wire:model="disputeFiles" class="text-sm"></x-ui.field>
                        <x-ui.button type="submit" size="sm" variant="destructive">{{ __('Open the dispute') }}</x-ui.button>
                    </form>
                </details>
            @endif

            {{-- The next step for whoever looks --}}
            @if ($team && $workers)
                <x-ui.card :title="__('Assign')">
                    <form wire:submit="assign" class="grid gap-3">
                        <x-ui.field :label="__('Who delivers')" for="so-assignee" :error="$err('assignee')">
                            <x-ui.select id="so-assignee" wire:model="assignee" :options="['' => __('Nobody yet: take into review')] + $workers" />
                        </x-ui.field>
                        <x-ui.button type="submit" variant="default">{{ __('Save') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($worker && in_array($status, [S::Submitted, S::InReview], true))
                <x-ui.card :title="__('Accept and start')">
                    <form wire:submit="accept" class="grid gap-3">
                        <div class="grid grid-cols-[1fr_100px] gap-2">
                            <x-ui.field :label="__('Price')" for="so-price" :hint="__('Leave empty to quote later.')" :error="$err('price')">
                                <x-ui.money-input id="so-price" wire:model="price" :currency="$currency" />
                            </x-ui.field>
                            <x-ui.field :label="__('Currency')" for="so-cur" :error="$err('currency')">
                                <x-ui.select id="so-cur" wire:model.live="currency" :options="$currencies" />
                            </x-ui.field>
                        </div>
                        <x-ui.field :label="__('Due by')" for="so-due" :error="$err('dueOn')">
                            <x-ui.input id="so-due" type="date" wire:model="dueOn" min="{{ today()->toDateString() }}" />
                        </x-ui.field>
                        <x-ui.button type="submit"><x-ui.icon name="circle-check" /> {{ __('Accept') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($worker && in_array($status, [S::Active, S::InRevision], true))
                <x-ui.card :title="__('Deliver the work')">
                    <form wire:submit="deliver" class="grid gap-3">
                        <x-ui.field :label="__('What you are delivering')" for="so-note" :error="$err('note')">
                            <x-ui.textarea id="so-note" wire:model="note" rows="3" maxlength="4000" />
                        </x-ui.field>
                        <label class="text-sm font-semibold">{{ __('Files') }}
                            <input type="file" multiple wire:model="deliveryFiles" class="mt-1 block w-full text-sm font-normal file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-1.5 file:font-semibold">
                        </label>
                        @if ($err('deliveryFiles') || $err('deliveryFiles.0')) <p class="text-sm font-semibold text-destructive">{{ $err('deliveryFiles') ?: $err('deliveryFiles.0') }}</p> @endif
                        <x-ui.button type="submit" wire:loading.attr="disabled"><x-ui.icon name="package-check" /> {{ __('Deliver') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($client && $status === S::Delivered)
                <x-ui.card :title="__('Review the delivery')">
                    <div class="grid gap-4">
                        <fieldset>
                            <legend class="text-[15px] font-semibold">{{ __('Your rating') }}</legend>
                            <div class="mt-1 flex gap-1">
                                @for ($i = 1; $i <= 5; $i++)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="so-rating" value="{{ $i }}" wire:model.live="rating" class="peer sr-only">
                                        <x-ui.icon name="star" @class(['size-7 peer-focus-visible:outline-2 peer-focus-visible:outline-ring', 'fill-current text-claim' => $rating >= $i, 'text-muted-foreground' => $rating < $i]) />
                                        <span class="sr-only">{{ $i }} {{ Str::plural('star', $i) }}</span>
                                    </label>
                                @endfor
                            </div>
                            @error('rating') <p class="mt-1 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                        </fieldset>
                        <x-ui.field :label="__('Feedback')" for="so-fb" :hint="__('Seen by the team and whoever delivered.')" :error="$err('feedback')">
                            <x-ui.textarea id="so-fb" wire:model="feedback" rows="3" maxlength="2000" />
                        </x-ui.field>
                        <x-ui.checkbox id="so-consent" wire:model="publicConsent" :label="__('You may quote this feedback publicly, with my first name')" />
                        <x-ui.button wire:click="approve"><x-ui.icon name="circle-check" /> {{ __('Approve') }}</x-ui.button>
                        <div class="border-t border-border-soft pt-3">
                            <x-ui.field :label="__('Or ask for changes')" for="so-comments" :error="$err('comments')">
                                <x-ui.textarea id="so-comments" wire:model="comments" rows="3" maxlength="4000" :placeholder="__('What needs to change')" />
                            </x-ui.field>
                            <x-ui.button variant="default" class="mt-2" wire:click="revise"><x-ui.icon name="rotate-ccw" /> {{ __('Ask for changes') }}</x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            @endif

            @if ($order->review && ($team || $role))
                <x-ui.card :title="__('Review')">
                    <p class="flex gap-0.5" aria-label="{{ __(':rating of 5 stars', ['rating' => $order->review->rating]) }}">
                        @for ($i = 1; $i <= 5; $i++) <x-ui.icon name="star" @class(['size-5', 'fill-current text-claim' => $order->review->rating >= $i, 'text-muted-foreground' => $order->review->rating < $i]) /> @endfor
                    </p>
                    <p class="mt-2 whitespace-pre-line">{{ $order->review->body }}</p>
                    <p class="mt-2 text-sm text-muted-foreground">{{ $order->review->public_consent ? __('May be quoted publicly.') : __('Not for public use.') }}</p>
                </x-ui.card>
            @endif

            @if ($worker && $status === S::Approved)
                <x-ui.button wire:click="close" wire:confirm="Close the order? Do this once anything left, such as an invoice, is settled."><x-ui.icon name="check" /> {{ __('Close the order') }}</x-ui.button>
            @endif

            @php
                $cancellable = $team ? ! in_array($status, [S::Approved, S::Closed, S::Cancelled], true) : ($role && $status->clientCancels());
            @endphp
            @if ($cancellable)
                <details class="rounded border border-border bg-card px-[15px] py-3 shadow-panel">
                    <summary class="cursor-pointer font-semibold">{{ $role === 'assignee' && ! $team ? __('Decline this order') : __('Cancel this order') }}</summary>
                    <div class="mt-3 grid gap-2">
                        <x-ui.field :label="__('Reason')" for="so-reason" :hint="$client ? __('Optional.') : __('The client sees this.')" :error="$err('reason')">
                            <x-ui.textarea id="so-reason" wire:model="reason" rows="2" maxlength="1000" />
                        </x-ui.field>
                        <x-ui.button variant="destructive" wire:click="cancel" wire:confirm="Cancel this order?">{{ __('Cancel the order') }}</x-ui.button>
                    </div>
                </details>
            @endif
        </aside>
    </div>
</div>
