<div class="grid gap-4">
    @error('invitation')
        <x-ui.alert variant="danger" role="alert">{{ $message }}</x-ui.alert>
    @enderror
    <x-ui.data-table id="invitations" :rows="$rows" :columns="['role' => __('Role'), 'status' => __('Status'), 'inviter' => __('Invited by'), 'sent' => __('Sent')]"
                     :search="__('Search by email or name')" :filters="1" :active="count($roleFilter)" :selected="$selected" :export="$this->exportDialog()"
                     :label="__('Invitations')" :sorts="['sent_at' => __('Sent'), 'email' => __('Email')]" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="status" :current="$status" :items="['all' => __('All'), 'pending' => __('Pending')]" :counts="$counts" :label="__('Invitation views')" />
        </x-slot:views>
        @if ($roles)
            <x-slot:menu><x-ui.menu-item icon="user-plus" wire:click="$set('inviting', true)">{{ __('Invite user') }}</x-ui.menu-item></x-slot:menu>
            <x-slot:actions>
                <x-ui.button size="sm" class="h-[38px]" wire:click="$set('inviting', true)"><x-ui.icon name="plus" /> {{ __('Invite user') }}</x-ui.button>
            </x-slot:actions>
        @endif
        <x-slot:panel>
            <x-ui.dt-facet :label="__('Role')" :active="count($roleFilter)">
                @foreach ($roleFacet as [$value, $name, $n])
                    <x-ui.dt-option wire:model.live="roleFilter" value="{{ $value }}" :count="$n" wire:key="f-r-{{ $value }}">{{ $name }}</x-ui.dt-option>
                @endforeach
            </x-ui.dt-facet>
        </x-slot:panel>
        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip :label="__('Search')" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($roleFilter) <x-ui.dt-chip :label="__('Role')" wire:click="$set('roleFilter', [])">{{ collect($roleFacet)->whereIn(0, $roleFilter)->pluck(1)->implode(', ') }}</x-ui.dt-chip> @endif
        </x-slot:chips>
        <x-slot:bulk>
            @if ($canExport) <x-ui.button size="sm" variant="default" class="h-8" x-on:click="$wire.openExport(hidden)"><x-ui.icon name="download" /> {{ __('Export') }}</x-ui.button> @endif
            @if ($canRevoke)
                <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="revokeSelected" wire:confirm="Revoke the selected invitations that are still pending? Their links stop working.">
                    <x-ui.icon name="ban" /> {{ __('Revoke') }}
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="mail" :title="$search !== '' ? __('No invitations match') : ($status === 'pending' ? __('No pending invitations') : __('No invitations yet'))">
                @if ($roles) {{ __('Invite staff, admins or professionals with Invite user. They choose their own password.') }} @else {{ __('Invitations your team sends will show here.') }} @endif
            </x-ui.empty>
        @else
            <x-ui.table :caption="__('Invitations')" min="760px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="email" :sort="$sort" :dir="$dir">{{ __('Email') }}</x-ui.th>
                    <x-ui.th data-col="role" filter>{{ __('Role') }}</x-ui.th>
                    <x-ui.th data-col="status">{{ __('Status') }}</x-ui.th>
                    <x-ui.th data-col="inviter">{{ __('Invited by') }}</x-ui.th>
                    <x-ui.th data-col="sent" column="sent_at" :sort="$sort" :dir="$dir">{{ __('Sent') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $inv)
                    @php
                        $state = $inv->status();
                        $variant = ['pending' => 'primary', 'accepted' => 'success', 'expired' => 'outline', 'revoked' => 'danger'][$state];
                    @endphp
                    <x-ui.dt-row wire:key="inv-{{ $inv->id }}" :id="$inv->id" :title="$inv->email" :selected="$selected">
                        <x-ui.dt-select :id="$inv->id" :label="__('Select ').$inv->email" />
                        <td class="max-w-[300px] py-2 pr-3 pl-1">
                            <span class="block truncate font-semibold">{{ $inv->email }}</span>
                            @if ($inv->name) <small class="block truncate text-[13px] text-muted-foreground">{{ $inv->name }}</small> @endif
                        </td>
                        <td class="px-3 py-2" data-col="role"><x-ui.badge :variant="$inv->role->isAdminLevel() ? 'claim' : 'outline'">{{ $inv->role->label() }}</x-ui.badge></td>
                        <td class="px-3 py-2" data-col="status">
                            <x-ui.badge :variant="$variant">{{ ucfirst($state) }}</x-ui.badge>
                            @if ($state === 'pending')
                                <span class="mt-0.5 block text-xs whitespace-nowrap text-muted-foreground">{{ trans_choice(':count day left|:count days left', max(1, (int) ceil(now()->diffInDays($inv->expires_at)))) }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="inviter">{{ $inv->inviter?->name ?? 'Removed user' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="sent"><time datetime="{{ $inv->sent_at->toIso8601String() }}" title="{{ $inv->sent_at->apxDateTime() }}">{{ $inv->sent_at->diffInMinutes() < 1 ? __('Just now') : $inv->sent_at->diffForHumans(short: true) }}</time></td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            @php $mayResend = in_array($state, ['pending', 'expired'], true) && in_array($inv->role, $roles, true); @endphp
                            <x-ui.menu :label="__('Actions for :email', ['email' => $inv->email])">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $inv->id }})">{{ __('Quick view') }}</x-ui.menu-item>
                                @if ($mayResend) <x-ui.menu-item icon="send" wire:click="resend({{ $inv->id }})">{{ __('Resend') }}</x-ui.menu-item> @endif
                                <x-ui.menu-item icon="mail" :copy="$inv->email">{{ __('Copy email') }}</x-ui.menu-item>
                                @if ($state === 'pending' && $canRevoke)
                                    <hr class="my-1.5 border-border-soft">
                                    <x-ui.menu-item icon="ban" key="Del" danger wire:click="revoke({{ $inv->id }})" wire:confirm="Revoke the invitation to {{ $inv->email }}? Its link stops working.">{{ __('Revoke') }}</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>

    <x-ui.drawer model="viewing" :title="$viewed?->email ?? 'Invitation'" :sub="$viewed?->name" :ids="$rows->pluck('id')">
        @if ($viewed)
            @php $vs = $viewed->status(); @endphp
            <dl class="grid grid-cols-[120px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                <dt class="text-muted-foreground">{{ __('Role') }}</dt><dd><x-ui.badge :variant="$viewed->role->isAdminLevel() ? 'claim' : 'outline'">{{ $viewed->role->label() }}</x-ui.badge></dd>
                <dt class="text-muted-foreground">{{ __('Status') }}</dt><dd><x-ui.badge :variant="['pending' => 'primary', 'accepted' => 'success', 'expired' => 'outline', 'revoked' => 'danger'][$vs]">{{ ucfirst($vs) }}</x-ui.badge></dd>
                <dt class="text-muted-foreground">{{ __('Invited by') }}</dt><dd>{{ $viewed->inviter?->name ?? 'Removed user' }}</dd>
                <dt class="text-muted-foreground">{{ __('Sent') }}</dt><dd>{{ $viewed->sent_at->apxDateTime() }}</dd>
                @if ($vs === 'pending') <dt class="text-muted-foreground">{{ __('Expires') }}</dt><dd>{{ $viewed->expires_at->apxDateTime() }}</dd> @endif
            </dl>
            <p class="mt-5 text-sm text-muted-foreground">{{ __('The link in the email works once and expires after 7 days. The person sets their own password.') }}</p>
        @endif
        @if ($viewed)
            <x-slot:footer>
                @if (in_array($vs, ['pending', 'expired'], true) && in_array($viewed->role, $roles, true)) <x-ui.button size="sm" wire:click="resend({{ $viewed->id }})"><x-ui.icon name="send" /> {{ __('Resend') }}</x-ui.button> @endif
                @if ($vs === 'pending' && $canRevoke) <x-ui.button size="sm" variant="ghost-danger" wire:click="revoke({{ $viewed->id }})" wire:confirm="Revoke the invitation to {{ $viewed->email }}? Its link stops working.">{{ __('Revoke') }}</x-ui.button> @endif
            </x-slot:footer>
        @endif
    </x-ui.drawer>

    @if ($roles)
        <x-ui.modal model="inviting" :title="__('Invite someone')">
            <form wire:submit="send" id="invite-form" class="space-y-4" novalidate>
                <x-ui.field :label="__('Email')" for="inv-email" :error="$errors->first('email')">
                    <x-ui.input id="inv-email" type="email" wire:model="email" autocomplete="off" :invalid="$errors->has('email')" required />
                </x-ui.field>
                <x-ui.field :label="__('Name')" for="inv-name" :hint="__('Optional. Used to greet them in the email.')" :error="$errors->first('name')">
                    <x-ui.input id="inv-name" wire:model="name" autocomplete="off" />
                </x-ui.field>
                <x-ui.field :label="__('Role')" for="inv-role" :error="$errors->first('role')">
                    <x-ui.select id="inv-role" wire:model.live="role" :placeholder="__('Choose a role')" :invalid="$errors->has('role')">
                        @foreach ($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                @if ($picked = App\Enums\Role::tryFrom($role))
                    <p class="rounded border border-border-soft bg-card-head px-3 py-2 text-sm text-muted-foreground">{{ $picked->describe() }}</p>
                @endif
                <p class="text-sm text-muted-foreground">{{ __('The link works once and expires after 7 days. They set their own password.') }}</p>
            </form>
            <x-slot:footer>
                <x-ui.button variant="default" @click="open = null">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="invite-form" wire:loading.attr="disabled" wire:target="send">
                    <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="send" />
                    {{ __('Send invitation') }}
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
