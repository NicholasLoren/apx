@php
    use App\Enums\Role;
    use App\Support\UserAdmin;

    $statusVariant = ['active' => 'success', 'unverified' => 'outline', 'suspended' => 'danger'];
    $me = auth()->user();
@endphp

<div>
    @php $roleNames = collect($roleFacet)->whereIn(0, $roleFilter)->pluck(1)->implode(', '); @endphp
    <x-ui.data-table id="users" :rows="$rows" :columns="['roles' => __('Roles'), 'status' => __('Status'), 'joined' => __('Joined'), 'seen' => __('Last seen'), 'id' => 'ID']" :hidden="['id']"
                     :search="__('Search by name or email')" :filters="1" :active="count($roleFilter)" :selected="$selected" :export="$this->exportDialog()"
                     :label="__('Users')" :sorts="['name' => __('Name'), 'created_at' => __('Joined'), 'last_seen_at' => __('Last seen')]" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="status" :current="$status" :items="$tabs" :counts="$counts" :label="__('User views')">
                @if ($trashed)
                    <x-slot:after>
                        <a href="{{ route('dashboard.trash', ['type' => 'users']) }}" class="inline-flex h-11 flex-none items-center gap-1.5 px-3 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground hover:no-underline" title="{{ __('Deleted users') }}">
                            <x-ui.icon name="trash-2" class="size-4" /> {{ __('Trash') }} <span class="font-mono text-xs font-normal">{{ $trashed }}</span>
                        </a>
                    </x-slot:after>
                @endif
            </x-ui.dt-views>
        </x-slot:views>

        <x-slot:menu>
            @can('invitations.create') <x-ui.menu-item icon="user-plus" :href="route('dashboard.invitations', ['invite' => 1])">{{ __('Invite user') }}</x-ui.menu-item> @endcan
            @if ($trashed) <x-ui.menu-item icon="trash-2" :href="route('dashboard.trash', ['type' => 'users'])">{{ __('Open trash') }}</x-ui.menu-item> @endif
        </x-slot:menu>

        <x-slot:actions>
            @can('invitations.create') <x-ui.button size="sm" class="h-[38px]" href="{{ route('dashboard.invitations', ['invite' => 1]) }}"><x-ui.icon name="plus" /> {{ __('Invite user') }}</x-ui.button> @endcan
        </x-slot:actions>

        <x-slot:panel>
            <x-ui.dt-facet :label="__('Role')" :active="count($roleFilter)">
                @foreach ($roleFacet as [$value, $name, $n])
                    <x-ui.dt-option wire:model.live="roleFilter" value="{{ $value }}" :count="$n" wire:key="f-role-{{ $value }}">{{ $name }}</x-ui.dt-option>
                @endforeach
            </x-ui.dt-facet>
        </x-slot:panel>

        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip :label="__('Search')" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($roleFilter) <x-ui.dt-chip :label="__('Role')" wire:click="$set('roleFilter', [])">{{ $roleNames }}</x-ui.dt-chip> @endif
        </x-slot:chips>

        <x-slot:bulk>
            @if ($can['update']) <x-ui.button size="sm" variant="default" class="h-8" wire:click="$set('bulkRoles', true)"><x-ui.icon name="shield" /> {{ __('Change roles') }}</x-ui.button> @endif
            @if ($can['export']) <x-ui.button size="sm" variant="default" class="h-8" x-on:click="$wire.openExport(hidden)"><x-ui.icon name="download" /> {{ __('Export') }}</x-ui.button> @endif
            @if ($can['delete'])
                <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="trashSelected"
                             wire:confirm="Move the selected people to the trash? They are signed out, and accounts can be restored for {{ setting('retention.trash_days') }} days.">
                    <x-ui.icon name="trash-2" /> {{ __('Move to trash') }}
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="search" :title="__('No users match')">{{ __('Try another name, or clear the filters.') }}
                <x-slot:action><x-ui.button variant="default" wire:click="clearFilters">{{ __('Clear filters') }}</x-ui.button></x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table :caption="__('Users')" min="820px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="name" :sort="$sort" :dir="$dir">{{ __('Name') }}</x-ui.th>
                    <x-ui.th data-col="roles" filter>{{ __('Roles') }}</x-ui.th>
                    <x-ui.th data-col="status">{{ __('Status') }}</x-ui.th>
                    <x-ui.th data-col="joined" column="created_at" :sort="$sort" :dir="$dir">{{ __('Joined') }}</x-ui.th>
                    <x-ui.th data-col="seen" column="last_seen_at" :sort="$sort" :dir="$dir">{{ __('Last seen') }}</x-ui.th>
                    <x-ui.th data-col="id" align="right">{{ __('ID') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $u)
                    @php $state = $this->statusOf($u); $manage = UserAdmin::mayManage($me, $u); @endphp
                    <x-ui.dt-row wire:key="u-{{ $u->id }}" :id="$u->id" :title="$u->name" :selected="$selected">
                        <x-ui.dt-select :id="$u->id" :label="__('Select ').$u->name" />
                        <td class="py-2 pr-3 pl-1">
                            <button type="button" wire:click="$set('viewing', {{ $u->id }})" class="flex cursor-pointer items-center gap-2.5 text-left" tabindex="-1">
                                <x-ui.avatar :user="$u" class="size-7 text-[11px]" />
                                <span class="min-w-0">
                                    <span class="block max-w-[30ch] truncate font-semibold hover:text-link">{{ $u->name }} @if ($u->is($me)) <span class="font-normal text-muted-foreground">{{ __('(you)') }}</span> @endif</span>
                                    <small class="block max-w-[30ch] truncate text-[13px] text-muted-foreground">{{ $u->email }}</small>
                                </span>
                            </button>
                        </td>
                        <td class="px-3 py-2" data-col="roles">
                            <span class="flex flex-wrap gap-1">
                                @foreach ($u->roles as $r)
                                    @php $re = Role::tryFrom($r->name); @endphp
                                    <x-ui.badge :variant="$re?->isAdminLevel() ? 'claim' : 'outline'">{{ $re?->label() ?? $r->name }}</x-ui.badge>
                                @endforeach
                            </span>
                        </td>
                        <td class="px-3 py-2" data-col="status"><x-ui.badge :variant="$statusVariant[$state]">{{ ucfirst($state) }}</x-ui.badge></td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="joined" data-label="Joined">{{ $u->created_at?->apxDate() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="seen" data-label="Seen">{{ $u->last_seen_at?->diffForHumans(short: true) ?? 'Never' }}</td>
                        <td class="px-3 py-2 text-right font-mono text-sm text-muted-foreground" data-col="id">{{ $u->id }}</td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu :label="__('Actions for :name', ['name' => $u->name])">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $u->id }})">{{ __('Quick view') }}</x-ui.menu-item>
                                <x-ui.menu-item icon="arrow-right" key="O" :href="route('dashboard.users.show', $u)">{{ __('Open page') }}</x-ui.menu-item>
                                @if ($manage && $can['update'])
                                    <x-ui.menu-item icon="shield" key="E" wire:click="editRoles({{ $u->id }})">{{ __('Change roles') }}</x-ui.menu-item>
                                @endif
                                @if ($manage && $can['suspend'])
                                    <x-ui.menu-item :icon="$u->isSuspended() ? 'lock-open' : 'lock'" wire:click="suspend({{ $u->id }}, {{ $u->isSuspended() ? 'false' : 'true' }})"
                                                    :wire:confirm="$u->isSuspended() ? null : 'Suspend '.$u->name.'? They are signed out everywhere and cannot sign in until reactivated.'">
                                        {{ $u->isSuspended() ? __('Reactivate') : __('Suspend') }}
                                    </x-ui.menu-item>
                                @endif
                                <x-ui.menu-item icon="mail" :copy="$u->email">{{ __('Copy email') }}</x-ui.menu-item>
                                <x-ui.menu-item icon="link" :copy="route('dashboard.users.show', $u)">{{ __('Copy link') }}</x-ui.menu-item>
                                @if ($manage && $can['delete'])
                                    <hr class="my-1.5 border-border-soft">
                                    <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash({{ $u->id }})" wire:confirm="Move {{ $u->name }} to the trash? They are signed out, and the account can be restored for {{ setting('retention.trash_days') }} days.">{{ __('Move to trash') }}</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>

    <x-ui.drawer model="viewing" :title="$viewed?->name ?? 'User'" :sub="$viewed?->email" :ids="$rows->pluck('id')">
        @if ($viewed)
            <div class="flex items-center gap-4">
                <x-ui.avatar :user="$viewed" class="size-14 text-lg" />
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold">{{ $viewed->name }}</p>
                    <p class="truncate text-muted-foreground">{{ $viewed->email }}</p>
                </div>
            </div>
            <dl class="mt-6 grid grid-cols-[140px_1fr] gap-x-4 gap-y-3 text-[15px]">
                <dt class="text-muted-foreground">{{ __('Status') }}</dt>
                <dd><x-ui.badge :variant="$statusVariant[$this->statusOf($viewed)]">{{ ucfirst($this->statusOf($viewed)) }}</x-ui.badge></dd>
                <dt class="text-muted-foreground">{{ __('Roles') }}</dt>
                <dd>{{ $viewed->roles->map(fn ($r) => Role::tryFrom($r->name)?->label() ?? $r->name)->implode(', ') }}</dd>
                <dt class="text-muted-foreground">{{ __('Joined') }}</dt>
                <dd>{{ $viewed->created_at?->apxDate() }}</dd>
                <dt class="text-muted-foreground">{{ __('Last seen') }}</dt>
                <dd>{{ $viewed->last_seen_at?->apxDateTime() ?? 'Never' }}</dd>
                <dt class="text-muted-foreground">{{ __('Email verified') }}</dt>
                <dd>{{ $viewed->email_verified_at?->apxDate() ?? 'Not yet' }}</dd>
                <dt class="text-muted-foreground">{{ __('Sign-in') }}</dt>
                <dd>{{ collect([$viewed->hasPassword() ? __('Password') : null])->merge($viewed->socialAccounts->map(fn ($a) => $a->provider->label()))->filter()->implode(', ') ?: __('None') }}
                    @if ($viewed->two_factor_confirmed_at) {{ __('· two-factor on') }} @endif</dd>
            </dl>
            @if ($suspended = $viewed->suspended_at)
                <x-ui.alert variant="danger" class="mt-6">{{ __('Suspended since :apx_date_time.', ['apx_date_time' => $suspended->apxDateTime()]) }}</x-ui.alert>
            @endif
        @endif
        <x-slot:footer>
            @if ($viewed) <x-ui.button size="sm" href="{{ route('dashboard.users.show', $viewed) }}" wire:navigate>{{ __('Open page') }} <x-ui.icon name="arrow-right" /></x-ui.button> @endif
            @if ($viewed && UserAdmin::mayManage($me, $viewed))
                @if ($can['update']) <x-ui.button size="sm" variant="default" wire:click="editRoles({{ $viewed->id }})"><x-ui.icon name="shield" /> {{ __('Change roles') }}</x-ui.button> @endif
                @if ($can['delete']) <x-ui.button size="sm" variant="ghost-danger" class="ml-auto" wire:click="trash({{ $viewed->id }})" wire:confirm="Move {{ $viewed->name }} to the trash?">{{ __('Move to trash') }}</x-ui.button> @endif
            @elseif ($viewed)
                <p class="text-sm text-muted-foreground">{{ $viewed->is($me) ? __('Change your own account from Account settings.') : __('Only a super admin can change this account.') }}</p>
            @endif
        </x-slot:footer>
    </x-ui.drawer>

    @include('livewire.dashboard.partials.roles-modal')

    @if ($can['update'])
        <x-ui.modal model="bulkRoles" :title="__('Change roles for ').(count($selected) === 1 ? __('1 person') : count($selected).' people')">
            <form wire:submit="saveBulkRoles" id="bulk-roles-form" class="space-y-4">
                <fieldset>
                    <legend class="text-sm font-semibold">{{ __('Action') }}</legend>
                    <div class="mt-2 inline-flex rounded border border-border p-0.5" role="group">
                        @foreach (['add' => 'Add a role', 'remove' => 'Remove a role'] as $mode => $text)
                            <label class="cursor-pointer rounded px-3 py-1.5 text-sm font-semibold has-checked:bg-primary has-checked:text-primary-foreground">
                                <input type="radio" value="{{ $mode }}" wire:model="bulkMode" class="sr-only"> {{ $text }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-ui.field :label="__('Role')" for="bulk-role" :error="$errors->first('bulkRole')" :hint="__('Everyone keeps Client. People you may not manage are skipped.')">
                    <x-ui.select id="bulk-role" wire:model="bulkRole" :placeholder="__('Choose a role')" :invalid="$errors->has('bulkRole')">
                        @foreach ($assignable as $r) @if ($r !== Role::Client) <option value="{{ $r->value }}">{{ $r->label() }}</option> @endif @endforeach
                    </x-ui.select>
                </x-ui.field>
            </form>
            <x-slot:footer>
                <x-ui.button variant="default" wire:click="$set('bulkRoles', false)">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="bulk-roles-form">{{ __('Save roles') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
