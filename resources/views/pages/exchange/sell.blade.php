@php $user = auth()->user(); @endphp
<x-layouts::app :title="__('Sell on the P2P exchange')"
    :description="__('Post ore, tailings or mining equipment with your price, quantity, order limits, payment methods and handover terms. Buyers order and agree the final terms with you.')">
    <x-apx.page-header :title="__('P2P exchange')" :eyebrow="__('Sell')"
        :lead="__('Post an offer with your terms. Buyers order within them, and you agree the final price, quantity and handover in the order chat.')">
        <x-slot:actions>
            <div class="inline-flex rounded border border-border bg-card p-1 shadow-panel" role="group" aria-label="{{ __('Buy or sell') }}">
                <a href="{{ route('exchange.index') }}" class="rounded-[3px] px-4 py-2 font-semibold text-foreground hover:no-underline">{{ __('Buy') }}</a>
                <a href="{{ route('exchange.sell') }}" aria-current="page" class="rounded-[3px] bg-primary px-4 py-2 font-semibold text-primary-foreground hover:no-underline">{{ __('Sell') }}</a>
            </div>
        </x-slot:actions>
    </x-apx.page-header>

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <x-ui.card :title="__('How selling works')">
            <ol class="grid gap-4">
                @foreach ([
                    ['package-plus', __('Post an offer'), 'Ore, tailings or equipment, with the specification, photos and reports, your price (or invite offers), the quantity available, the smallest and largest order, the payment methods you accept and how it changes hands.'],
                    ['shield-check', __('We check it'), 'Moderators review every offer before it goes live, usually within one working day.'],
                    ['messages-square', __('Agree the terms'), 'A buyer orders within your terms. You accept, or propose different terms, in the order chat. Nothing is binding until you both accept the same terms.'],
                    ['landmark', __('Get paid'), 'Give your bank details, or how to pay by card, on the order. The buyer pays and records it with proof; you confirm the money is in your account.'],
                    ['truck', __('Hand over'), 'Only once you have the money: deliver, or let the buyer collect or inspect. Mark the order as handed over and attach the documents.'],
                    ['circle-check', __('Complete and rate'), 'The order completes when the buyer confirms receipt, or when the inspection time passes without a dispute. You rate each other.'],
                ] as $i => [$icon, $title, $text])
                    <li class="grid grid-cols-[40px_1fr] gap-3">
                        <span class="grid size-10 place-items-center rounded-full border border-border bg-card-head"><x-ui.icon :name="$icon" class="size-5 text-muted-foreground" /></span>
                        <span><b>{{ $i + 1 }}. {{ $title }}</b><span class="mt-0.5 block text-[15px] text-muted-foreground">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ol>
        </x-ui.card>

        <aside class="grid gap-4">
            <x-ui.card :title="__('Start selling')">
                @if ($user?->can('listings.create'))
                    <div class="grid gap-2">
                        <x-ui.button :href="route('dashboard.listings.create')" ping><x-ui.icon name="plus" /> {{ __('Post an offer') }}</x-ui.button>
                        <x-ui.button variant="default" :href="route('dashboard.listings')">{{ __('My listings') }}</x-ui.button>
                        <x-ui.button variant="default" :href="route('dashboard.orders')">{{ __('My trades') }}</x-ui.button>
                    </div>
                @elseif ($user)
                    <p class="text-[15px]">{{ __('Selling needs the Lister role. Ask for it from your dashboard; our team usually decides within one working day.') }}</p>
                    <x-ui.button class="mt-3" :href="route('dashboard')">{{ __('Ask for the Lister role') }}</x-ui.button>
                @else
                    <p class="text-[15px]">{{ __('Create a free account, then ask for the Lister role.') }}</p>
                    <x-ui.button class="mt-3" :href="sign_up_url()" ping>{{ __('Create an account') }}</x-ui.button>
                    <p class="mt-2 text-sm">{{ __('Already have one?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>.</p>
                @endif
            </x-ui.card>
            <x-apx.sample-notice>
                {{ __('Mines, claims and joint ventures are listed on the') }} <a href="{{ route('marketplace.index') }}">{{ __('marketplace') }}</a> {{ __('and agreed offline with our team. Payments are by bank transfer or card, straight to you; :value records them. Payment held by a licensed partner until delivery comes later.', ['value' => config('app.name')]) }}
            </x-apx.sample-notice>
        </aside>
    </div>
</x-layouts::app>
