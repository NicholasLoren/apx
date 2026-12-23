@php
    use App\Enums\OrderStatus;
    use App\Support\Exchange\Reputation;
    $status = $order->status;
    $err = fn ($k) => $errors->first($k);
    $me = auth()->id();
    $priceFixed = $listing && $listing->price_minor !== null && ! $listing->negotiable;
    $step = array_search($status, OrderStatus::path(), true);
@endphp

<div class="grid gap-5">
    {{-- Heading, steps and who is who --}}
    <header class="grid gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $order->title }}</h1>
            <x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
        </div>
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span>{{ __('Order') }} <b class="font-mono text-foreground">{{ $order->reference }}</b></span>
            <span>{{ __('Placed :apx_date', ['apx_date' => $order->created_at->apxDate()]) }}</span>
            @if ($listing && ! $listing->trashed()) <a href="{{ route('marketplace.show', $listing->slug) }}">{{ __('View the offer') }}</a> @endif
            @if ($order->agreed_at) <a href="{{ route('dashboard.orders.agreement', $order) }}" target="_blank">{{ __('Print the agreement') }}</a> @endif
        </p>
        @if ($step !== false)
            <ol class="flex flex-wrap gap-x-1 gap-y-2 text-[13px]" aria-label="{{ __('Steps') }}">
                @foreach (OrderStatus::path() as $i => $s)
                    <li class="flex items-center gap-1" @if ($i === $step) aria-current="step" @endif>
                        <span @class(['inline-flex h-7 items-center gap-1.5 rounded-full border px-3', 'border-link bg-link/10 font-semibold text-foreground' => $i === $step, 'border-border-soft text-muted-foreground' => $i !== $step])>
                            @if ($i < $step) <x-ui.icon name="check" class="size-3.5 text-up" /> @endif {{ $s->label() }}
                        </span>
                        @unless ($loop->last) <x-ui.icon name="chevron-right" class="size-3.5 text-muted-foreground" /> @endunless
                    </li>
                @endforeach
            </ol>
        @endif
    </header>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
        {{-- Order chat (FR-74) --}}
        <section aria-labelledby="chat-h" class="rounded border border-border bg-card shadow-panel" wire:poll.{{ max(2, (int) setting('exchange.chat_refresh_seconds')) }}s.visible="poll">
            <div class="flex items-center justify-between gap-3 rounded-t border-b border-border bg-card-head px-[15px] py-2.5">
                <h2 id="chat-h" class="font-bold">{{ __('Order chat') }}</h2>
                <span class="text-[13px] text-muted-foreground">{{ __('Seen by :value, :value2 and :value3 staff', ['value' => $order->buyer?->name ?? 'the buyer', 'value2' => $order->seller?->name ?? 'the seller', 'value3' => config('app.name')]) }}</span>
            </div>
            <ol class="grid max-h-[60dvh] gap-3 overflow-y-auto px-[15px] py-4" aria-live="polite" aria-relevant="additions"
                x-data="{ stick: true }" @scroll="stick = $el.scrollHeight - $el.scrollTop - $el.clientHeight < 80"
                x-init="$el.scrollTop = $el.scrollHeight; new MutationObserver(() => stick && ($el.scrollTop = $el.scrollHeight)).observe($el, { childList: true, subtree: true })">
                @foreach ($messages as $m)
                    @php $mine = $m->user_id === $me; @endphp
                    <li wire:key="m-{{ $m->id }}" @class(['flex', 'justify-end' => $mine, 'justify-center' => $m->system])>
                        @if ($m->system)
                            <p class="max-w-[90%] rounded border border-border-soft bg-card-head px-3 py-2 text-center text-[13px] text-muted-foreground">
                                <x-ui.icon name="info" class="mr-1 inline size-3.5" /> <span class="whitespace-pre-line">{{ $m->body }}</span>
                                <span class="mt-0.5 block text-xs">{{ $m->created_at->apxDateTime() }}</span>
                            </p>
                        @else
                            <div @class(['max-w-[85%] rounded px-3 py-2 text-[15px]', 'bg-link/10' => $mine, 'border border-border-soft bg-card-head' => ! $mine])>
                                <p class="text-[13px] font-semibold">{{ $mine ? __('You') : ($m->user?->name ?? 'Deleted account'.($m->party ? ' ('.$m->party.')' : '')) }}
                                    @if ($m->user_id && ! in_array($m->user_id, [$order->buyer_id, $order->seller_id], true)) <x-ui.badge variant="outline">{{ config('app.name') }}</x-ui.badge> @endif
                                    <span class="font-normal text-muted-foreground">· {{ $m->created_at->apxDateTime() }}</span>
                                </p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $m->body }}</p>
                                @foreach ($m->media as $file)
                                    @php $url = route('dashboard.orders.file', [$order, $file->uuid]); @endphp
                                    @if ($file->getCustomProperty('voice'))
                                        <span class="mt-2 flex items-center gap-2 text-sm"><x-ui.icon name="mic" class="size-4 flex-none text-muted-foreground" />
                                            <audio controls preload="none" src="{{ $url }}" class="h-9 max-w-full" aria-label="{{ __('Voice note from :name', ['name' => $mine ? __('you') : ($m->user?->name ?? __('the other side'))]) }}"></audio></span>
                                    @elseif (str_starts_with($file->mime_type, 'image/'))
                                        <a href="{{ $url }}" target="_blank" class="mt-2 block"><img src="{{ $url }}" alt="{{ $file->name }}" loading="lazy" class="max-h-48 rounded border border-border-soft"></a>
                                    @else
                                        <a href="{{ $url }}" class="mt-2 flex items-center gap-2 text-sm"><x-ui.icon name="file-text" /> {{ __(':name.pdf', ['name' => $file->name]) }} <span class="text-muted-foreground">{{ $file->human_readable_size }}</span></a>
                                    @endif
                                @endforeach
                                @if ($staff && ($m->flags || $m->reported_at))
                                    <p class="mt-2 flex flex-wrap gap-1.5 text-xs">
                                        @foreach ($m->flags ?? [] as $f) <x-ui.badge variant="claim">{{ __('Contains :f', ['f' => $f]) }}</x-ui.badge> @endforeach
                                        @if ($m->reported_at) <x-ui.badge variant="danger">{{ __('Reported: :report_reason', ['report_reason' => $m->report_reason]) }}</x-ui.badge> @endif
                                    </p>
                                @endif
                                @if ($party && ! $mine && $m->user_id && ! $m->reported_at)
                                    <details class="mt-1 text-xs">
                                        <summary class="cursor-pointer text-muted-foreground">{{ __('Report') }}</summary>
                                        <div class="mt-2 grid gap-2">
                                            <x-ui.input wire:model="reportReason" :placeholder="__('What is wrong with this message?')" :aria-label="__('Why you are reporting it')" />
                                            <x-ui.button size="sm" variant="default" wire:click="report({{ $m->id }})">{{ __('Report to :value', ['value' => config('app.name')]) }}</x-ui.button>
                                        </div>
                                    </details>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>

            @if ($party || $staff)
                <form wire:submit="send" class="grid gap-2 border-t border-border p-[15px]">
                    <x-ui.field :label="__('Message')" for="chat-body" :error="$err('body')">
                        <x-ui.textarea id="chat-body" wire:model="body" rows="3" maxlength="4000" :placeholder="__('Write to :value. Lab reports and photos can be attached.', ['value' => $other?->name ?? 'both sides'])" />
                    </x-ui.field>
                    @if ($files)
                        <ul class="flex flex-wrap gap-2 text-sm">
                            @foreach ($files as $i => $f)
                                <li class="flex items-center gap-1.5 rounded border border-border-soft px-2 py-1">{{ Str::limit($f->getClientOriginalName(), 30) }}
                                    <button type="button" wire:click="removeFile({{ $i }})" class="cursor-pointer text-muted-foreground" aria-label="{{ __('Remove :client_original_name', ['client_original_name' => $f->getClientOriginalName()]) }}"><x-ui.icon name="x" /></button></li>
                            @endforeach
                        </ul>
                    @endif
                    @foreach ($errors->get('files*') as $messages) <p class="text-sm font-semibold text-destructive" role="alert">{{ $messages[0] }}</p> @endforeach
                    @error('voice') <p class="text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded border border-border px-3 text-sm font-semibold hover:bg-card-head">
                            <x-ui.icon name="paperclip" /> {{ __('Attach') }}
                            <input type="file" wire:model="files" multiple accept="image/jpeg,image/png,image/webp,application/pdf" class="sr-only">
                        </label>
                        @if (setting('exchange.voice_notes'))
                            <div x-data="voiceRecorder({{ (int) setting('exchange.voice_max_seconds') }})" class="flex flex-wrap items-center gap-2">
                                <x-ui.button type="button" variant="default" x-show="state === 'idle' || state === 'denied'" @click="start()"><x-ui.icon name="mic" /> {{ __('Voice note') }}</x-ui.button>
                                <x-ui.button type="button" variant="destructive" x-cloak x-show="state === 'recording'" @click="stop()">
                                    <x-ui.icon name="square" /> {{ __('Stop') }} <span class="font-mono" x-text="clock"></span>
                                </x-ui.button>
                                <span x-cloak x-show="state === 'uploading'" class="text-sm text-muted-foreground" role="status">{{ __('Adding the voice note…') }}</span>
                                <span x-cloak x-show="state === 'ready'" class="flex items-center gap-2">
                                    <audio controls :src="preview" class="h-9 max-w-[220px]" aria-label="{{ __('Your voice note, not sent yet') }}"></audio>
                                    <button type="button" @click="discard()" class="cursor-pointer text-muted-foreground" aria-label="{{ __('Remove the voice note') }}"><x-ui.icon name="x" /></button>
                                </span>
                                <span x-cloak x-show="state === 'denied'" class="text-sm text-muted-foreground" role="alert">{{ __('Allow the microphone in your browser to record.') }}</span>
                            </div>
                        @endif
                        <x-ui.button type="submit" class="ml-auto" wire:loading.attr="disabled" wire:target="send,files"><x-ui.icon name="send" /> {{ __('Send') }}</x-ui.button>
                    </div>
                    <p class="text-xs text-muted-foreground">{{ __('Keep the conversation here: it is the record if anything goes wrong. Never pay anyone who asks you to move off :value.', ['value' => config('app.name')]) }}</p>
                </form>
            @endif
        </section>

        <aside class="grid gap-4">
            @error('status') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
            @error('accept') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror

            {{-- Terms: on the table, or agreed (FR-73) --}}
            <x-ui.card :title="$order->agreed_at ? __('Agreed terms') : __('Terms on the table')">
                @php $t = $order->agreed_at ? $order : $current; @endphp
                @if ($t)
                    <dl class="grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 text-[15px]">
                        <dt class="text-muted-foreground">{{ __('Quantity') }}</dt><dd>{{ $order->quantityLabel($t->quantity) }}</dd>
                        <dt class="text-muted-foreground">{{ __('Price') }}</dt><dd class="font-mono">{{ $order->money($t->price_minor) }} /{{ $order->unit }}</dd>
                        <dt class="text-muted-foreground">{{ __('Total') }}</dt><dd class="font-mono font-semibold">{{ $order->money($order->agreed_at ? $order->total_minor : $current->totalMinor()) }}</dd>
                        <dt class="text-muted-foreground">{{ __('Payment') }}</dt><dd>{{ $order->paymentMethodName($t->payment_method) }}</dd>
                        <dt class="text-muted-foreground">{{ __('Handover') }}</dt><dd>{{ $order->handoverName($t->handover) }}</dd>
                        <dt class="text-muted-foreground">{{ __('Inspection') }}</dt><dd>{{ $t->inspection_days ? $t->inspection_days.' '.Str::plural('day', $t->inspection_days).__(' after handover') : __('None') }}</dd>
                        @if ($t->terms) <dt class="text-muted-foreground">{{ __('Other') }}</dt><dd class="whitespace-pre-line">{{ $t->terms }}</dd> @endif
                    </dl>
                    {{-- FR-83: every charge, before agreeing and after --}}
                    @if ($charges && $charges['minor'] > 0)
                        <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-5 gap-y-1 border-t border-border-soft pt-3 text-sm">
                            <dt class="text-muted-foreground">{{ __('Commission') }}</dt>
                            <dd>{{ App\Support\Finance\Commission::describe($charges) }}: <span class="font-mono">{{ $order->money($charges['minor']) }}</span></dd>
                            @if ($role !== 'seller' && $charges['buyer_minor'] > 0)
                                <dt class="text-muted-foreground">{{ __('Buyer pays') }}</dt><dd class="font-mono font-semibold">{{ $order->money($charges['base_minor'] + $charges['buyer_minor']) }}</dd>
                            @endif
                            @if ($role !== 'buyer')
                                <dt class="text-muted-foreground">{{ __('Seller receives') }}</dt><dd class="font-mono font-semibold">{{ $order->money($charges['base_minor'] - $charges['seller_minor']) }}</dd>
                            @endif
                        </dl>
                        @unless ($order->agreed_at)
                            <p class="mt-1 text-[13px] text-muted-foreground">{{ __('At today\'s rate. The rate is fixed when both of you agree.') }}</p>
                        @endunless
                    @endif
                    @unless ($order->agreed_at)
                        <p class="mt-3 text-sm text-muted-foreground">{{ __('Proposed by :value, :apx_date_time.', ['value' => $current->user_id === $me ? 'you' : ($current->user?->name ?? 'a deleted account'), 'apx_date_time' => $current->created_at->apxDateTime()]) }}</p>
                    @endunless
                @endif

                @if ($canAccept)
                    <div class="mt-4 grid gap-2">
                        <x-ui.button wire:click="accept({{ $current->id }})" wire:confirm="Accept these terms? You both agree to them and the order moves on to handover.">
                            <x-ui.icon name="handshake" /> {{ __('Accept these terms') }}
                        </x-ui.button>
                    </div>
                @elseif ($party && $status === OrderStatus::PendingConfirmation)
                    <p class="mt-3 text-sm text-muted-foreground">{{ __('Waiting for :value to accept or counter.', ['value' => $other?->name ?? 'the other side']) }}</p>
                @endif

                @if ($party && $status === OrderStatus::PendingConfirmation && $listing)
                    <div class="mt-3">
                        <x-ui.button variant="default" size="sm" wire:click="$toggle('countering')" :aria-expanded="$countering ? 'true' : 'false'">
                            <x-ui.icon name="arrow-left-right" /> {{ $countering ? __('Close') : __('Propose different terms') }}
                        </x-ui.button>
                    </div>
                    @if ($countering)
                        <form wire:submit="propose" class="mt-4 grid gap-3" novalidate>
                            <x-ui.field :label="__('Quantity (:unit)', ['unit' => $order->unit])" for="c-qty" :error="$err('quantity')">
                                <x-ui.number-input id="c-qty" wire:model="counter.quantity" :decimals="3" :invalid="(bool) $err('quantity')" />
                            </x-ui.field>
                            @unless ($priceFixed)
                                <x-ui.field :label="__('Price per :unit (:currency)', ['unit' => $order->unit, 'currency' => $order->currency])" for="c-price" :error="$err('price')">
                                    <x-ui.money-input id="c-price" wire:model="counter.price" :currency="$order->currency" :invalid="(bool) $err('price')" />
                                </x-ui.field>
                            @endunless
                            <x-ui.field :label="__('Payment method')" for="c-pay" :error="$err('payment_method')">
                                <x-ui.select id="c-pay" wire:model="counter.payment_method" :options="array_intersect_key(App\Support\Lists\Lists::names('payment-methods'), array_flip($listing->payment_methods ?? []))" />
                            </x-ui.field>
                            <x-ui.field :label="__('Handover')" for="c-handover" :error="$err('handover')">
                                <x-ui.select id="c-handover" wire:model="counter.handover" :options="array_intersect_key(App\Models\Listing::FULFILMENT, array_flip($listing->fulfilment ?? []))" />
                            </x-ui.field>
                            <x-ui.field :label="__('Days to inspect')" for="c-days" :error="$err('inspection_days')">
                                <x-ui.number-input id="c-days" wire:model="counter.inspection_days" :decimals="0" :grouping="false" />
                            </x-ui.field>
                            <x-ui.field :label="__('Other conditions')" for="c-terms" :hint="__('Delivery point, sampling, timing, who pays transport.')" :error="$err('terms')">
                                <x-ui.textarea id="c-terms" wire:model="counter.terms" rows="3" maxlength="2000" />
                            </x-ui.field>
                            <x-ui.button type="submit">{{ __('Send proposal') }}</x-ui.button>
                        </form>
                    @endif
                @endif

                @if ($order->proposals->count() > 1)
                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer font-semibold">{{ __('All proposals (:count)', ['count' => $order->proposals->count()]) }}</summary>
                        <ol class="mt-2 grid gap-1.5 text-muted-foreground">
                            @foreach ($order->proposals as $p)
                                <li>{{ $p->created_at->apxDateTime() }}, {{ $p->user_id === $me ? 'you' : ($p->user?->name ?? 'deleted account') }}: {{ $p->summary($order) }}@if ($p->accepted_at) <x-ui.badge variant="success">{{ __('Accepted') }}</x-ui.badge>@endif</li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                @if ($order->agreed_at)
                    <x-slot:footer><span class="text-[13px] text-muted-foreground">
                        @if ($held > 0)
                            {{ __('Agreed :apx_date_time. The buyer paid :value online; :value holds the money until the order is complete.', ['apx_date_time' => $order->agreed_at->apxDateTime(), 'value' => config('app.name')]) }}
                        @else
                            {{ __('Agreed :apx_date_time. The buyer pays the seller by :payment_method_name; :value records the payment but does not hold it.', ['apx_date_time' => $order->agreed_at->apxDateTime(), 'payment_method_name' => $order->paymentMethodName(), 'value' => config('app.name')]) }}
                        @endif
                    </span></x-slot:footer>
                @endif
            </x-ui.card>

            {{-- Payment (FR-86): bank or card, paid outside APXTRACT and recorded here --}}
            @if ($order->agreed_at)
                <x-ui.card :title="__('Payment')" id="payment">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 text-[15px]">
                        <dt class="text-muted-foreground">{{ __('Amount') }}</dt><dd class="font-mono font-semibold">{{ $order->money($order->total_minor) }}</dd>
                        <dt class="text-muted-foreground">{{ __('Method') }}</dt><dd>{{ $order->paymentMethodName() }}</dd>
                        @if ($order->pay_by && ! $order->paid_at)
                            <dt class="text-muted-foreground">{{ __('Pay by') }}</dt><dd @class(['font-semibold text-destructive' => $order->pay_by->isPast() && $status === OrderStatus::AwaitingPayment])>{{ $order->pay_by->apxDate() }}</dd>
                        @endif
                        @if ($order->paid_at)
                            <dt class="text-muted-foreground">{{ __('Received') }}</dt><dd>{{ __(':apx_date_time, confirmed by the seller', ['apx_date_time' => $order->paid_at->apxDateTime()]) }}</dd>
                        @endif
                    </dl>

                    {{-- The seller's payment details, shown to the buyer and staff --}}
                    @if ($order->payment_details && $role !== 'seller')
                        <div class="mt-4 rounded border border-border-soft bg-card-head p-3">
                            <p class="text-[13px] font-semibold text-muted-foreground">{{ __('Pay to (from the seller, :apx_date_time)', ['apx_date_time' => $order->payment_details_at->apxDateTime()]) }}</p>
                            <p class="mt-1 whitespace-pre-line break-words font-mono text-sm">{{ $order->payment_details }}</p>
                        </div>
                    @endif

                    @if ($party && $role === 'seller' && $status === OrderStatus::AwaitingPayment)
                        <form wire:submit="savePaymentDetails" class="mt-4 grid gap-3">
                            <x-ui.field :label="__('Your payment details')" for="p-details" :error="$err('paymentDetails')"
                                :hint="__('Account name, bank, account number, branch and SWIFT code; or how to pay by card. The buyer is warned if you change them later.')">
                                <x-ui.textarea id="p-details" wire:model="paymentDetails" rows="5" maxlength="1000" class="font-mono text-sm" />
                            </x-ui.field>
                            <x-ui.button type="submit" :variant="$order->payment_details ? 'default' : 'primary'">{{ $order->payment_details ? __('Change the payment details') : __('Send the payment details') }}</x-ui.button>
                        </form>
                    @endif

                    @if (session('payment'))
                        <x-ui.alert :variant="match (session('payment')) { 'paid' => 'success', 'failed', 'unapplied' => 'danger', default => 'info' }" class="mt-4">
                            {{ match (session('payment')) {
                                'paid' => __('Payment received. :app holds it until the order is complete.', ['app' => config('app.name')]),
                                'failed' => __('The payment did not go through. You can try again.'),
                                'unapplied' => __('Your payment arrived but could not be matched to this order. Our team will contact you.'),
                                default => __('Pesapal has not confirmed the payment yet. This page updates once it does; do not pay again.'),
                            } }}
                        </x-ui.alert>
                    @endif

                    {{-- FR-85: pay APXTRACT online; held until the order is complete --}}
                    @if ($canPayOnline)
                        <div class="mt-4 grid gap-2 rounded border border-border-soft bg-card-head p-3">
                            <p class="font-semibold">{{ __('Pay online, protected') }}</p>
                            <p class="text-sm text-muted-foreground">{{ __('Pay :app by card or bank on Pesapal\'s secure page. We hold the money and pay the seller only after you confirm receipt or the inspection window ends. If a dispute is settled in your favour, you are refunded.', ['app' => config('app.name')]) }}</p>
                            @if ($testMode) <x-ui.alert variant="warning">{{ __('Test mode: no real money is taken.') }}</x-ui.alert> @endif
                            <x-ui.button wire:click="payOnline" wire:loading.attr="disabled" wire:target="payOnline">
                                <x-ui.icon name="shield-check" /> {{ __('Pay :amount online', ['amount' => $order->money($onlineAmount)]) }}
                            </x-ui.button>
                            @error('pay') <p class="text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <p class="mt-3 text-center text-sm text-muted-foreground">{{ __('or pay the seller directly') }}</p>
                    @endif

                    @if ($party && $role === 'buyer' && $status === OrderStatus::AwaitingPayment)
                        @if (! $order->payment_details)
                            <p class="mt-4 text-sm text-muted-foreground">{{ __('Waiting for the seller\'s payment details. You will be told when they arrive.') }}</p>
                        @else
                            <x-ui.alert variant="warning" class="mt-4">{{ __('Pay only to the details above. If they change, or someone asks you to pay elsewhere, call the seller on a number you already know before paying.') }}</x-ui.alert>
                            <form wire:submit="recordPayment" class="mt-4 grid gap-3" novalidate>
                                <p class="font-semibold">{{ __('When you have paid') }}</p>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <x-ui.field :label="__('Date paid')" for="p-date" :error="$err('paidOn')">
                                        <x-ui.input type="date" id="p-date" wire:model="paidOn" :max="now()->toDateString()" :invalid="(bool) $err('paidOn')" />
                                    </x-ui.field>
                                    <x-ui.field :label="__('Bank or card reference')" for="p-ref" :error="$err('paymentReference')">
                                        <x-ui.input id="p-ref" wire:model="paymentReference" maxlength="120" :invalid="(bool) $err('paymentReference')" />
                                    </x-ui.field>
                                </div>
                                <label class="text-sm font-semibold">{{ __('Proof of payment') }}
                                    <input type="file" wire:model="proofFiles" multiple accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1 block w-full text-sm font-normal file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                                    <span class="mt-1 block font-normal text-muted-foreground">{{ __('The transfer confirmation from your bank, or the card receipt.') }}</span>
                                </label>
                                @foreach ($errors->get('proofFiles*') as $messages) <p class="text-sm font-semibold text-destructive" role="alert">{{ $messages[0] }}</p> @endforeach
                                <x-ui.field :label="__('Note')" for="p-note" :hint="__('Optional.')">
                                    <x-ui.textarea id="p-note" wire:model="paymentNote" rows="2" maxlength="1000" />
                                </x-ui.field>
                                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="recordPayment,proofFiles"
                                    wire:confirm="Record a payment of {{ $order->money($order->total_minor) }}? The seller will check it arrived before handing over.">
                                    <x-ui.icon name="landmark" /> {{ __('I have paid') }}
                                </x-ui.button>
                            </form>
                        @endif
                    @endif

                    @if ($party && $role === 'seller' && $status === OrderStatus::PaymentProcessing)
                        <x-ui.alert variant="warning" class="mt-4">{{ __('Check that the money is in your account, on your bank statement or app. A receipt or screenshot alone is not proof that it arrived.') }}</x-ui.alert>
                        <div class="mt-3 grid gap-2">
                            <x-ui.button wire:click="confirmPayment" wire:confirm="Confirm {{ $order->money($order->total_minor) }} is in your account? The buyer can then expect the handover.">
                                <x-ui.icon name="circle-check" /> {{ __('The money has arrived') }}
                            </x-ui.button>
                            <details class="text-sm">
                                <summary class="cursor-pointer font-semibold">{{ __('It has not arrived') }}</summary>
                                <div class="mt-2 grid gap-2">
                                    <x-ui.field :label="__('What you see in your account')" for="p-nr" :error="$err('notReceivedReason')">
                                        <x-ui.textarea id="p-nr" wire:model="notReceivedReason" rows="2" maxlength="1000" />
                                    </x-ui.field>
                                    <x-ui.button size="sm" variant="default" wire:click="paymentNotReceived">{{ __('Tell the buyer') }}</x-ui.button>
                                </div>
                            </details>
                        </div>
                    @elseif ($role === 'buyer' && $status === OrderStatus::PaymentProcessing)
                        <p class="mt-4 text-sm text-muted-foreground">{{ __('Waiting for the seller to confirm the money arrived. Bank transfers can take a few working days.') }}</p>
                    @endif

                    @if ($payments->isNotEmpty())
                        <ol class="mt-4 grid gap-3 border-t border-border-soft pt-3 text-sm">
                            @foreach ($payments as $pay)
                                <li wire:key="pay-{{ $pay->id }}">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <b class="font-mono">{{ $pay->amount() }}</b> {{ $pay->methodName() }}, {{ $pay->paid_on?->apxDate() }}
                                        <x-ui.badge :variant="match ($pay->status) { 'confirmed' => 'success', 'not_received' => 'danger', 'refunded' => 'outline', default => 'claim' }">{{ $pay->statusLabel() }}</x-ui.badge>
                                    </p>
                                    <p class="text-muted-foreground">{{ __('Reference') }} <span class="font-mono">{{ $pay->psp_ref }}</span>@if ($pay->note) · {{ $pay->note }}@endif</p>
                                    @if ($pay->reject_reason) <p class="text-muted-foreground">{{ __('Seller: :reject_reason', ['reject_reason' => $pay->reject_reason]) }}</p> @endif
                                    @foreach ($pay->media as $file)
                                        <a href="{{ route('dashboard.orders.file', [$order, $file->uuid]) }}" target="_blank" class="mt-1 flex items-center gap-2"><x-ui.icon name="file-text" /> {{ $file->name }}</a>
                                    @endforeach
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    {{-- FR-84, FR-85: the money held for the seller and its payout --}}
                    @if ($held > 0 && ! $payout && in_array($role, ['seller', null], true))
                        <p class="mt-4 text-sm text-muted-foreground">{{ __(':app holds :amount for the seller until the order is complete.', ['app' => config('app.name'), 'amount' => $order->money(min($held, (int) $order->total_minor))]) }}</p>
                    @endif
                    @if ($payout && ($role === 'seller' || $finance))
                        <div class="mt-4 rounded border border-border-soft p-3 text-sm">
                            <p class="flex flex-wrap items-center gap-2"><b>{{ __('Payout to the seller') }}</b>
                                <x-ui.badge :variant="match ($payout->status) { 'sent' => 'success', 'cancelled' => 'outline', default => 'claim' }">{{ $payout->statusLabel() }}</x-ui.badge></p>
                            <p class="mt-1"><span class="font-mono">{{ $payout->money($payout->amount_minor) }}</span>
                                @if ($payout->commission_minor) <span class="text-muted-foreground">{{ __('(:gross less :commission commission)', ['gross' => $payout->money($payout->gross_minor), 'commission' => $payout->money($payout->commission_minor)]) }}</span> @endif</p>
                            <p class="text-muted-foreground">
                                @if ($payout->status === 'sent') {{ __('Sent :date, reference :ref.', ['date' => $payout->sent_at->apxDate(), 'ref' => $payout->sent_reference]) }}
                                @elseif ($payout->status === 'cancelled') {{ $payout->cancel_reason }}
                                @else {{ __('To be sent by :date.', ['date' => $payout->due_at?->apxDate()]) }} @if ($role === 'seller') <a href="{{ route('dashboard.money') }}">{{ __('Check your bank details') }}</a> @endif
                                @endif
                            </p>
                        </div>
                    @endif
                    @if ($finance && $onlinePayments->isNotEmpty())
                        <div class="mt-4 border-t border-border-soft pt-3 text-sm">
                            <p class="font-semibold">{{ __('Online payments') }}</p>
                            <ul class="mt-1 grid gap-2">
                                @foreach ($onlinePayments as $op)
                                    <li wire:key="op-{{ $op->id }}">
                                        <span class="font-mono">{{ $op->money($op->paid_minor ?? $op->amount_minor) }}</span>
                                        <x-ui.badge :variant="match ($op->status) { 'completed' => 'success', 'failed', 'reversed' => 'danger', default => 'outline' }">{{ __(App\Models\OnlinePayment::STATUSES[$op->status] ?? $op->status) }}</x-ui.badge>
                                        <span class="text-muted-foreground">{{ $op->reference }}@if ($op->method) · {{ $op->method }}@endif</span>
                                        @if ($op->problem) <span class="block text-destructive">{{ $op->problem }}</span> @endif
                                        @if ($op->refund_requested_at) <span class="block text-muted-foreground">{{ __('Refund of :amount requested :date.', ['amount' => $op->money($op->refund_minor), 'date' => $op->refund_requested_at->apxDate()]) }}</span>
                                        @elseif ($canRefund && $op->refundable())
                                            @if ($refundId === $op->id)
                                                <span class="mt-2 grid gap-2">
                                                    <x-ui.field :label="__('Why refund')" for="rf-note" :error="$err('refundNote')"><x-ui.textarea id="rf-note" wire:model="refundNote" rows="2" maxlength="250" /></x-ui.field>
                                                    <x-ui.button size="sm" variant="destructive" wire:click="refund" wire:confirm="Ask Pesapal to refund {{ $op->money($op->paid_minor ?? $op->amount_minor) }} to the buyer?">{{ __('Request the refund') }}</x-ui.button>
                                                </span>
                                            @else
                                                <x-ui.button size="sm" variant="ghost" wire:click="startRefund({{ $op->id }})">{{ __('Refund') }}</x-ui.button>
                                            @endif
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </x-ui.card>
            @endif

            {{-- Next step for each side (FR-75) --}}
            @if ($party && $role === 'seller' && $status === OrderStatus::AwaitingDelivery)
                <x-ui.card :title="__('Hand over')">
                    <form wire:submit="fulfil" class="grid gap-3">
                        <x-ui.field :label="__('Note for the buyer')" for="h-note" :hint="__('Optional. Waybill, collection details, what was done.')" :error="$err('handoverNote')">
                            <x-ui.textarea id="h-note" wire:model="handoverNote" rows="3" maxlength="2000" />
                        </x-ui.field>
                        <label class="text-sm">{{ __('Documents (optional)') }}
                            <input type="file" wire:model="handoverFiles" multiple accept="image/jpeg,image/png,image/webp,application/pdf" class="mt-1 block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:border-border file:bg-card file:px-3 file:py-2 file:font-semibold">
                        </label>
                        @foreach ($errors->get('handoverFiles*') as $messages) <p class="text-sm font-semibold text-destructive" role="alert">{{ $messages[0] }}</p> @endforeach
                        <x-ui.button type="submit" wire:confirm="Mark the order as handed over? The buyer's inspection time starts now."><x-ui.icon name="truck" /> {{ __('Mark as handed over') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($party && $role === 'buyer' && in_array($status, [OrderStatus::AwaitingDelivery, OrderStatus::UnderInspection], true))
                <x-ui.card title="{{ $status === OrderStatus::UnderInspection ? __('Inspect and confirm') : __('When it arrives') }}">
                    @if ($status === OrderStatus::UnderInspection && $order->inspection_ends_at)
                        <p class="mb-3 text-sm">{{ __('The seller handed over on :apx_date. Confirm receipt, or open a dispute before', ['apx_date' => $order->fulfilled_at->apxDate()]) }} <b>{{ $order->inspection_ends_at->apxDateTime() }}</b>{{ __('; after that the order completes on its own.') }}</p>
                    @endif
                    <x-ui.button wire:click="confirmReceipt" wire:confirm="Confirm you received what you agreed? The order will be complete." class="w-full"><x-ui.icon name="circle-check" /> {{ __('Confirm receipt') }}</x-ui.button>
                </x-ui.card>
            @endif

            @if ($party && in_array($status, [OrderStatus::PendingConfirmation, OrderStatus::AwaitingPayment, OrderStatus::PaymentProcessing, OrderStatus::AwaitingDelivery, OrderStatus::UnderInspection], true))
                <details class="rounded border border-border bg-card p-[15px] shadow-panel">
                    <summary class="cursor-pointer font-semibold">{{ in_array($status, [OrderStatus::PendingConfirmation, OrderStatus::AwaitingPayment], true) ? __('Cancel or dispute') : __('Something is wrong') }}</summary>
                    <div class="mt-3 grid gap-3">
                        <x-ui.field :label="__('Reason')" for="o-reason" :error="$err('reason')"
                            :hint="$status === OrderStatus::PendingConfirmation ? __('Optional before terms are agreed.') : __('Both sides and our team will see it.')">
                            <x-ui.textarea id="o-reason" wire:model="reason" rows="3" maxlength="2000" />
                        </x-ui.field>
                        <div class="flex flex-wrap gap-2">
                            @if (in_array($status, [OrderStatus::PendingConfirmation, OrderStatus::AwaitingPayment], true))
                                <x-ui.button size="sm" variant="default" wire:click="cancel" wire:confirm="Cancel this order?">{{ __('Cancel the order') }}</x-ui.button>
                            @endif
                            @if ($status !== OrderStatus::PendingConfirmation)
                                <x-ui.button size="sm" variant="destructive" wire:click="dispute" wire:confirm="Open a dispute? Our team will step in.">{{ __('Open a dispute') }}</x-ui.button>
                            @endif
                        </div>
                    </div>
                </details>
            @endif

            @if ($status === OrderStatus::Disputed)
                <x-ui.card :title="__('Dispute')">
                    <p class="text-sm">{{ __('Opened :apx_date_time. :dispute_reason', ['apx_date_time' => $order->disputed_at->apxDateTime(), 'dispute_reason' => $order->dispute_reason]) }}</p>
                    @if ($staff)
                        <form wire:submit="resolve" class="mt-4 grid gap-3">
                            <x-ui.field :label="__('Outcome')" for="r-outcome" :error="$err('resolution')">
                                <x-ui.select id="r-outcome" wire:model="outcome" :placeholder="__('Choose')" :options="['completed' => __('Complete the order'), 'cancelled' => __('Cancel the order (no money moved)'), 'refunded' => __('Refunded: the seller paid the buyer back')]" />
                            </x-ui.field>
                            <x-ui.field :label="__('What you decided and why')" for="r-note">
                                <x-ui.textarea id="r-note" wire:model="resolution" rows="3" maxlength="2000" />
                            </x-ui.field>
                            <x-ui.button type="submit">{{ __('Settle the dispute') }}</x-ui.button>
                        </form>
                    @else
                        <p class="mt-2 text-sm text-muted-foreground">{{ __('Our team is looking at it and may ask for evidence in the chat.') }}</p>
                    @endif
                </x-ui.card>
            @elseif ($order->resolution)
                <x-ui.card :title="__('Dispute settled')"><p class="text-sm">{{ $order->resolution }}</p></x-ui.card>
            @endif

            {{-- Ratings (FR-76) --}}
            @if ($role && $status === OrderStatus::Completed)
                <x-ui.card :title="__('Rating')">
                    @if ($myRating)
                        <p class="text-sm">{{ __('You gave :stars :value.:value2', ['stars' => $myRating->stars, 'value' => Str::plural('star', $myRating->stars), 'value2' => $myRating->comment ? ' “'.$myRating->comment.'”' : '']) }}</p>
                    @elseif ($party)
                        <form wire:submit="rate" class="grid gap-3">
                            <fieldset>
                                <legend class="text-sm font-semibold">{{ __('How was trading with :value?', ['value' => $other?->name ?? 'them']) }}</legend>
                                <div class="mt-2 flex gap-1">
                                    @foreach (range(1, 5) as $n)
                                        <label class="cursor-pointer">
                                            <input type="radio" wire:model="stars" value="{{ $n }}" class="peer sr-only">
                                            <span class="grid size-11 place-items-center rounded border border-border text-lg peer-checked:border-link peer-checked:bg-link/10 peer-focus-visible:outline-2 peer-focus-visible:outline-ring" aria-label="{{ $n }} {{ Str::plural('star', $n) }}">{{ $n }}★</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('stars') <p class="mt-1 text-sm font-semibold text-destructive">{{ $message }}</p> @enderror
                            </fieldset>
                            <x-ui.field :label="__('Comment')" for="rt-comment" :hint="__('Optional. The other side and our team see it.')">
                                <x-ui.textarea id="rt-comment" wire:model="comment" rows="2" maxlength="1000" />
                            </x-ui.field>
                            <x-ui.button type="submit">{{ __('Send rating') }}</x-ui.button>
                        </form>
                    @endif
                    @if ($theirRating)
                        <p class="mt-3 text-sm text-muted-foreground">{{ __(':value gave you :stars :value2.', ['value' => $other?->name, 'stars' => $theirRating->stars, 'value2' => Str::plural('star', $theirRating->stars)]) }}</p>
                    @endif
                </x-ui.card>
            @endif

            {{-- The two sides and their record --}}
            <x-ui.card :title="__('Buyer and seller')" flush>
                @foreach (['seller' => $order->seller, 'buyer' => $order->buyer] as $side => $u)
                    <div class="border-b border-border-soft px-[15px] py-3 last:border-0">
                        <p class="text-[13px] text-muted-foreground">{{ ucfirst($side) }}{{ $u?->id === $me ? ' (you)' : '' }}</p>
                        <p class="font-semibold">{{ $u?->name ?? 'Deleted account' }}</p>
                        @if ($u && ($r = $reputation[$side] ?? null))
                            <x-apx.trader-record :record="$r" class="mt-1" />
                        @endif
                    </div>
                @endforeach
                @if ($party && $other)
                    <div class="px-[15px] py-3">
                        @if ($blocked)
                            <x-ui.button size="sm" variant="ghost" wire:click="block(false)">{{ __('Unblock :name', ['name' => $other->name]) }}</x-ui.button>
                        @else
                            <x-ui.button size="sm" variant="ghost" wire:click="block" wire:confirm="Block {{ $other->name }}? Neither of you can start a new order with the other. This order and its chat stay on record.">{{ __('Block :name', ['name' => $other->name]) }}</x-ui.button>
                        @endif
                    </div>
                @endif
            </x-ui.card>
        </aside>
    </div>
</div>
