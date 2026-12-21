@php
    use App\Enums\Role;
    $me = auth()->user();
    $statusVariant = ['active' => 'success', 'unverified' => 'outline', 'suspended' => 'danger'];
    $dl = 'grid grid-cols-[150px_minmax(0,1fr)] gap-x-4 gap-y-3 text-[15px] max-sm:grid-cols-1 max-sm:gap-y-0.5 [&>dt]:text-muted-foreground max-sm:[&>dd]:mb-2.5';
@endphp

<div>
    <x-ui.record :title="$user->name" :sub="$user->email" one="person" :tabs="$tabs" :tab="$tab"
                 :position="$near ? [$near[0], $near[1]] : null"
                 :prev="$near && $near[2] ? route('dashboard.users.show', $near[2]) : null" :next="$near && $near[3] ? route('dashboard.users.show', $near[3]) : null">
        <x-slot:avatar>
            <x-ui.avatar :user="$user" class="size-14 text-lg" />
        </x-slot:avatar>
        <x-slot:labels>
            <x-ui.badge :variant="$statusVariant[$status]">{{ ucfirst($status) }}</x-ui.badge>
            @foreach ($user->roles as $r)
                @php $re = Role::tryFrom($r->name); @endphp
                <x-ui.badge :variant="$re?->isAdminLevel() ? 'claim' : 'outline'">{{ $re?->label() ?? $r->name }}</x-ui.badge>
            @endforeach
        </x-slot:labels>
        <x-slot:actions>
            @if ($manage && $can['update']) <x-ui.button size="sm" variant="default" class="h-[38px]" wire:click="editRoles({{ $user->id }})"><x-ui.icon name="shield" /> {{ __('Change roles') }}</x-ui.button> @endif
            @if ($user->is($me)) <x-ui.button size="sm" variant="default" class="h-[38px]" href="{{ route('account') }}"><x-ui.icon name="pencil" /> {{ __('Account settings') }}</x-ui.button> @endif
        </x-slot:actions>
        <x-slot:more>
            @if ($manage && $can['update']) <x-ui.menu-item icon="shield" key="E" wire:click="editRoles({{ $user->id }})">{{ __('Change roles') }}</x-ui.menu-item> @endif
            @if ($manage && $can['suspend'])
                <x-ui.menu-item :icon="$user->isSuspended() ? 'lock-open' : 'lock'" wire:click="suspend({{ $user->isSuspended() ? 'false' : 'true' }})"
                                :wire:confirm="$user->isSuspended() ? null : 'Suspend '.$user->name.'? They are signed out everywhere and cannot sign in until reactivated.'">{{ $user->isSuspended() ? __('Reactivate') : __('Suspend') }}</x-ui.menu-item>
            @endif
            <x-ui.menu-item icon="mail" :copy="$user->email">{{ __('Copy email') }}</x-ui.menu-item>
            <x-ui.menu-item icon="link" :copy="route('dashboard.users.show', $user)">{{ __('Copy link') }}</x-ui.menu-item>
            @if ($manage && $can['delete'])
                <hr class="my-1.5 border-border-soft">
                <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash" wire:confirm="Move {{ $user->name }} to the trash? They are signed out, and the account can be restored for {{ setting('retention.trash_days') }} days.">{{ __('Move to trash') }}</x-ui.menu-item>
            @endif
        </x-slot:more>

        @if ($tab === 'overview')
            <dl class="{{ $dl }}">
                <dt>{{ __('Email') }}</dt><dd><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></dd>
                <dt>{{ __('Status') }}</dt><dd><x-ui.badge :variant="$statusVariant[$status]">{{ ucfirst($status) }}</x-ui.badge>@if ($user->suspended_at) <span class="text-sm text-muted-foreground">{{ __('since :apx_date', ['apx_date' => $user->suspended_at->apxDate()]) }}</span>@endif</dd>
                <dt>{{ __('Email verified') }}</dt><dd>{{ $user->email_verified_at?->apxDate() ?? 'Not yet' }}</dd>
                <dt>{{ __('Sign-in') }}</dt><dd>{{ collect([$user->hasPassword() ? __('Password') : null])->merge($user->socialAccounts->map(fn ($a) => $a->provider->label()))->filter()->implode(', ') ?: __('None') }}@if ($user->two_factor_confirmed_at) {{ __('· two-factor on') }} @endif</dd>
                <dt>{{ __('Joined') }}</dt><dd>{{ $user->created_at?->apxDate() }}</dd>
                <dt>{{ __('Last seen') }}</dt><dd>{{ $user->last_seen_at?->diffForHumans() ?? 'Never' }}</dd>
                <dt>{{ __('User ID') }}</dt><dd class="font-mono text-sm">{{ $user->id }}</dd>
            </dl>
        @elseif ($tab === 'activity')
            @include('livewire.dashboard.partials.activity')
        @elseif ($tab === 'listings')
            @forelse ($listings as $l)
                <a href="{{ route('dashboard.listings.show', $l) }}" wire:navigate class="flex items-center gap-3 border-b border-border-soft py-2.5 text-foreground last:border-0 hover:no-underline hover:[&_b]:text-link">
                    <span class="min-w-0 flex-1"><b class="block truncate font-semibold">{{ $l->title }}</b><small class="text-[13px] text-muted-foreground">L-{{ $l->id }} · {{ $l->priceLabel() }}</small></span>
                    <x-ui.badge :variant="$l->status->badge()">{{ $l->status->label() }}</x-ui.badge>
                </a>
            @empty
                <x-ui.empty icon="package" :title="__('No listings')">{{ __(':name has not listed anything.', ['name' => $user->name]) }}</x-ui.empty>
            @endforelse
        @elseif ($tab === 'consultations')
            @forelse ($consultations as $c)
                <a href="{{ route('dashboard.consultations.show', $c) }}" wire:navigate class="flex items-center gap-3 border-b border-border-soft py-2.5 text-foreground last:border-0 hover:no-underline hover:[&_b]:text-link">
                    <span class="min-w-0 flex-1"><b class="block truncate font-semibold">#{{ $c->id }} {{ $c->serviceLabel() }}</b><small class="block truncate text-[13px] text-muted-foreground">{{ $c->details }}</small></span>
                    <x-ui.badge :variant="$c->status->badge()">{{ $c->status->label() }}</x-ui.badge>
                </a>
            @empty
                <x-ui.empty icon="message-square" :title="__('No consultations')">{{ __(':name has not booked a consultation.', ['name' => $user->name]) }}</x-ui.empty>
            @endforelse
        @endif

        <x-slot:side>
            <x-ui.card :title="__('Roles')">
                <x-slot:heading>@if ($manage && $can['update']) <x-ui.button size="sm" variant="default" class="ml-auto h-8" wire:click="editRoles({{ $user->id }})">{{ __('Change') }}</x-ui.button> @endif</x-slot:heading>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($user->roles as $r)
                        @php $re = Role::tryFrom($r->name); @endphp
                        <x-ui.badge :variant="$re?->isAdminLevel() ? 'claim' : 'outline'">{{ $re?->label() ?? $r->name }}</x-ui.badge>
                    @endforeach
                </div>
                <p class="mt-3 text-sm text-muted-foreground">{{ $user->roles->map(fn ($r) => Role::tryFrom($r->name)?->describe())->filter()->implode(' ') }}</p>
                @unless ($manage)
                    <p class="mt-3 text-sm text-muted-foreground">{{ $user->is($me) ? __('You cannot change your own roles.') : __('Only a super admin can change this account.') }}</p>
                @endunless
            </x-ui.card>
            <x-ui.card :title="__('Record')">
                <dl class="grid grid-cols-[90px_1fr] gap-y-2 text-sm [&>dt]:text-muted-foreground">
                    <dt>{{ __('Created') }}</dt><dd>{{ $user->created_at?->apxDate() }}</dd>
                    <dt>{{ __('Updated') }}</dt><dd>{{ $user->updated_at?->diffForHumans() }}</dd>
                    <dt>{{ __('Deleted') }}</dt><dd>{{ __('No. Deleting keeps it in the trash for :trash_days days.', ['trash_days' => setting('retention.trash_days')]) }}</dd>
                </dl>
            </x-ui.card>
        </x-slot:side>
    </x-ui.record>

    @if ($manage && $can['update']) @include('livewire.dashboard.partials.roles-modal') @endif
</div>
