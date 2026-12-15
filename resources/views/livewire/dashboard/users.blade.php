@php
    use App\Enums\Role;
    use App\Support\UserAdmin;

    $statusVariant = ['active' => 'success', 'unverified' => 'outline', 'suspended' => 'danger'];
    $me = auth()->user();
@endphp

<div>
    @php $roleNames = collect($roleFacet)->whereIn(0, $roleFilter)->pluck(1)->implode(', '); @endphp
    <x-ui.data-table id="users" :rows="$rows" :columns="['roles' => 'Roles', 'status' => 'Status', 'joined' => 'Joined', 'seen' => 'Last seen', 'id' => 'ID']" :hidden="['id']"
                     search="Search by name or email" :filters="1" :active="count($roleFilter)" :selected="$selected" :export="$can['export']"
                     label="Users" :sorts="['name' => 'Name', 'created_at' => 'Joined', 'last_seen_at' => 'Last seen']" :sorted="[$sort, $dir]">
        <x-slot:views>
            <x-ui.dt-views model="status" :current="$status" :items="$tabs" :counts="$counts" label="User views">
                @if ($trashed)
                    <x-slot:after>
                        <a href="{{ route('dashboard.trash', ['type' => 'users']) }}" class="inline-flex h-11 flex-none items-center gap-1.5 px-3 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground hover:no-underline" title="Deleted users">
                            <x-ui.icon name="trash-2" class="size-4" /> Trash <span class="font-mono text-xs font-normal">{{ $trashed }}</span>
                        </a>
                    </x-slot:after>
                @endif
            </x-ui.dt-views>
        </x-slot:views>

        <x-slot:menu>
            @can('invitations.create') <x-ui.menu-item icon="user-plus" :href="route('dashboard.invitations', ['invite' => 1])">Invite user</x-ui.menu-item> @endcan
            @if ($trashed) <x-ui.menu-item icon="trash-2" :href="route('dashboard.trash', ['type' => 'users'])">Open trash</x-ui.menu-item> @endif
        </x-slot:menu>

        <x-slot:actions>
            @can('invitations.create') <x-ui.button size="sm" class="h-[38px]" href="{{ route('dashboard.invitations', ['invite' => 1]) }}"><x-ui.icon name="plus" /> Invite user</x-ui.button> @endcan
        </x-slot:actions>

        <x-slot:panel>
            <x-ui.dt-facet label="Role" :active="count($roleFilter)">
                @foreach ($roleFacet as [$value, $name, $n])
                    <x-ui.dt-option wire:model.live="roleFilter" value="{{ $value }}" :count="$n" wire:key="f-role-{{ $value }}">{{ $name }}</x-ui.dt-option>
                @endforeach
            </x-ui.dt-facet>
        </x-slot:panel>

        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip label="Search" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($roleFilter) <x-ui.dt-chip label="Role" wire:click="$set('roleFilter', [])">{{ $roleNames }}</x-ui.dt-chip> @endif
        </x-slot:chips>

        <x-slot:bulk>
            @if ($can['update']) <x-ui.button size="sm" variant="default" class="h-8" wire:click="$set('bulkRoles', true)"><x-ui.icon name="shield" /> Change roles</x-ui.button> @endif
            @if ($can['export']) <x-ui.button size="sm" variant="default" class="h-8" wire:click="export"><x-ui.icon name="download" /> Export</x-ui.button> @endif
            @if ($can['delete'])
                <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="trashSelected"
                             wire:confirm="Move the selected people to the trash? They are signed out, and accounts can be restored for 30 days.">
                    <x-ui.icon name="trash-2" /> Move to trash
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            <x-ui.empty icon="search" title="No users match">Try another name, or clear the filters.
                <x-slot:action><x-ui.button variant="default" wire:click="clearFilters">Clear filters</x-ui.button></x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table caption="Users" min="820px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="name" :sort="$sort" :dir="$dir">Name</x-ui.th>
                    <x-ui.th data-col="roles" filter>Roles</x-ui.th>
                    <x-ui.th data-col="status">Status</x-ui.th>
                    <x-ui.th data-col="joined" column="created_at" :sort="$sort" :dir="$dir">Joined</x-ui.th>
                    <x-ui.th data-col="seen" column="last_seen_at" :sort="$sort" :dir="$dir">Last seen</x-ui.th>
                    <x-ui.th data-col="id" align="right">ID</x-ui.th>
                    <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $u)
                    @php $state = $this->statusOf($u); $manage = UserAdmin::mayManage($me, $u); @endphp
                    <x-ui.dt-row wire:key="u-{{ $u->id }}" :id="$u->id" :title="$u->name" :selected="$selected">
                        <x-ui.dt-select :id="$u->id" :label="'Select '.$u->name" />
                        <td class="py-2 pr-3 pl-1">
                            <button type="button" wire:click="$set('viewing', {{ $u->id }})" class="flex cursor-pointer items-center gap-2.5 text-left" tabindex="-1">
                                <span class="grid size-7 flex-none place-items-center rounded-full bg-primary text-[11px] font-bold text-primary-foreground" aria-hidden="true">{{ $u->initials() }}</span>
                                <span class="min-w-0">
                                    <span class="block max-w-[30ch] truncate font-semibold hover:text-link">{{ $u->name }} @if ($u->is($me)) <span class="font-normal text-muted-foreground">(you)</span> @endif</span>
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
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="joined" data-label="Joined">{{ $u->created_at?->format('j M Y') }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="seen" data-label="Seen">{{ $u->last_seen_at?->diffForHumans(short: true) ?? 'Never' }}</td>
                        <td class="px-3 py-2 text-right font-mono text-sm text-muted-foreground" data-col="id">{{ $u->id }}</td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu label="Actions for {{ $u->name }}">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $u->id }})">Quick view</x-ui.menu-item>
                                @if ($manage && $can['update'])
                                    <x-ui.menu-item icon="shield" key="E" wire:click="editRoles({{ $u->id }})">Change roles</x-ui.menu-item>
                                @endif
                                @if ($manage && $can['suspend'])
                                    <x-ui.menu-item :icon="$u->isSuspended() ? 'lock-open' : 'lock'" wire:click="suspend({{ $u->id }}, {{ $u->isSuspended() ? 'false' : 'true' }})"
                                                    :wire:confirm="$u->isSuspended() ? null : 'Suspend '.$u->name.'? They are signed out everywhere and cannot sign in until reactivated.'">
                                        {{ $u->isSuspended() ? 'Reactivate' : 'Suspend' }}
                                    </x-ui.menu-item>
                                @endif
                                <x-ui.menu-item icon="mail" :copy="$u->email">Copy email</x-ui.menu-item>
                                <x-ui.menu-item icon="link" :copy="route('dashboard.users', ['user' => $u->id])">Copy link</x-ui.menu-item>
                                @if ($manage && $can['delete'])
                                    <hr class="my-1.5 border-border-soft">
                                    <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash({{ $u->id }})" wire:confirm="Move {{ $u->name }} to the trash? They are signed out, and the account can be restored for 30 days.">Move to trash</x-ui.menu-item>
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
                <span class="grid size-14 place-items-center rounded-full bg-primary text-lg font-bold text-primary-foreground">{{ $viewed->initials() }}</span>
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold">{{ $viewed->name }}</p>
                    <p class="truncate text-muted-foreground">{{ $viewed->email }}</p>
                </div>
            </div>
            <dl class="mt-6 grid grid-cols-[140px_1fr] gap-x-4 gap-y-3 text-[15px]">
                <dt class="text-muted-foreground">Status</dt>
                <dd><x-ui.badge :variant="$statusVariant[$this->statusOf($viewed)]">{{ ucfirst($this->statusOf($viewed)) }}</x-ui.badge></dd>
                <dt class="text-muted-foreground">Roles</dt>
                <dd>{{ $viewed->roles->map(fn ($r) => Role::tryFrom($r->name)?->label() ?? $r->name)->implode(', ') }}</dd>
                <dt class="text-muted-foreground">Joined</dt>
                <dd>{{ $viewed->created_at?->format('j F Y') }}</dd>
                <dt class="text-muted-foreground">Last seen</dt>
                <dd>{{ $viewed->last_seen_at?->format('j F Y, H:i') ?? 'Never' }}</dd>
                <dt class="text-muted-foreground">Email verified</dt>
                <dd>{{ $viewed->email_verified_at?->format('j F Y') ?? 'Not yet' }}</dd>
                <dt class="text-muted-foreground">Sign-in</dt>
                <dd>{{ collect([$viewed->hasPassword() ? 'Password' : null])->merge($viewed->socialAccounts->map(fn ($a) => $a->provider->label()))->filter()->implode(', ') ?: 'None' }}
                    @if ($viewed->two_factor_confirmed_at) · two-factor on @endif</dd>
            </dl>
            @if ($suspended = $viewed->suspended_at)
                <x-ui.alert variant="danger" class="mt-6">Suspended since {{ $suspended->format('j F Y, H:i') }}.</x-ui.alert>
            @endif
        @endif
        <x-slot:footer>
            @if ($viewed && UserAdmin::mayManage($me, $viewed))
                @if ($can['update']) <x-ui.button size="sm" variant="default" wire:click="editRoles({{ $viewed->id }})"><x-ui.icon name="shield" /> Change roles</x-ui.button> @endif
                @if ($can['delete']) <x-ui.button size="sm" variant="ghost-danger" class="ml-auto" wire:click="trash({{ $viewed->id }})" wire:confirm="Move {{ $viewed->name }} to the trash?">Move to trash</x-ui.button> @endif
            @elseif ($viewed)
                <p class="text-sm text-muted-foreground">{{ $viewed->is($me) ? 'Change your own account from Account settings.' : 'Only a super admin can change this account.' }}</p>
            @endif
        </x-slot:footer>
    </x-ui.drawer>

    <x-ui.modal model="editing" :title="'Change roles'.($editingUser ? ' of '.$editingUser->name : '')">
        <form wire:submit="saveRoles" id="roles-form">
            <fieldset>
                <legend class="text-sm text-muted-foreground">A person gets the widest grant of all their roles. Team roles sign in with a password only.</legend>
                <div class="mt-3 space-y-1">
                    @foreach (Role::cases() as $r)
                        @php $allowed = in_array($r, $assignable, true); @endphp
                        <label @class(['flex items-start gap-3 rounded px-2 py-2', 'hover:bg-card-head cursor-pointer' => $allowed, 'opacity-60' => ! $allowed])>
                            <input type="checkbox" value="{{ $r->value }}" wire:model="roles" @disabled(! $allowed) class="mt-1 size-[18px] accent-link">
                            <span><span class="block font-semibold">{{ $r->label() }} @unless ($allowed) <span class="text-xs font-normal text-muted-foreground">(super admin only)</span> @endunless</span>
                                <span class="block text-sm text-muted-foreground">{{ $r->describe() }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @error('roles') <p class="mt-3 text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @enderror
        </form>
        <x-slot:footer>
            <x-ui.button variant="default" wire:click="cancelRoles">Cancel</x-ui.button>
            <x-ui.button type="submit" form="roles-form" wire:loading.attr="disabled" wire:target="saveRoles">Save roles</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    @if ($can['update'])
        <x-ui.modal model="bulkRoles" :title="'Change roles for '.(count($selected) === 1 ? '1 person' : count($selected).' people')">
            <form wire:submit="saveBulkRoles" id="bulk-roles-form" class="space-y-4">
                <fieldset>
                    <legend class="text-sm font-semibold">Action</legend>
                    <div class="mt-2 inline-flex rounded border border-border p-0.5" role="group">
                        @foreach (['add' => 'Add a role', 'remove' => 'Remove a role'] as $mode => $text)
                            <label class="cursor-pointer rounded px-3 py-1.5 text-sm font-semibold has-checked:bg-primary has-checked:text-primary-foreground">
                                <input type="radio" value="{{ $mode }}" wire:model="bulkMode" class="sr-only"> {{ $text }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-ui.field label="Role" for="bulk-role" :error="$errors->first('bulkRole')" hint="Everyone keeps Client. People you may not manage are skipped.">
                    <x-ui.select id="bulk-role" wire:model="bulkRole" placeholder="Choose a role" :invalid="$errors->has('bulkRole')">
                        @foreach ($assignable as $r) @if ($r !== Role::Client) <option value="{{ $r->value }}">{{ $r->label() }}</option> @endif @endforeach
                    </x-ui.select>
                </x-ui.field>
            </form>
            <x-slot:footer>
                <x-ui.button variant="default" wire:click="$set('bulkRoles', false)">Cancel</x-ui.button>
                <x-ui.button type="submit" form="bulk-roles-form">Save roles</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
