@php
    use App\Enums\Role;
    use App\Support\UserAdmin;

    $statusVariant = ['active' => 'success', 'unverified' => 'outline', 'suspended' => 'danger'];
    $me = auth()->user();
@endphp

<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.card flush>
        <div class="flex flex-wrap items-center gap-3 px-[15px] py-3">
            <x-ui.search id="user-search" label="Search by name or email" wire:model.live.debounce.300ms="search" />
            <label class="sr-only" for="user-role">Role</label>
            <x-ui.select id="user-role" wire:model.live="role" class="h-11 w-auto min-w-40" placeholder="All roles">
                @foreach (Role::cases() as $r) <option value="{{ $r->value }}">{{ $r->label() }}</option> @endforeach
            </x-ui.select>
            <label class="sr-only" for="user-status">Status</label>
            <x-ui.select id="user-status" wire:model.live="status" class="h-11 w-auto min-w-36" placeholder="Any status"
                         :options="['active' => 'Active', 'unverified' => 'Unverified', 'suspended' => 'Suspended']" />
            @if ($search !== '' || $role !== '' || $status !== '')
                <x-ui.button variant="link" size="sm" wire:click="$set('search', ''); $set('role', ''); $set('status', '')">Clear filters</x-ui.button>
            @endif
            <span class="flex-1"></span>
            <span wire:loading class="text-sm text-muted-foreground">Updating…</span>
            @if ($can['export'])
                <x-ui.button variant="default" wire:click="export"><x-ui.icon name="download" /> Export</x-ui.button>
            @endif
        </div>

        @if ($rows->isEmpty())
            <x-ui.empty icon="users" title="No users match">Try another name, or clear the filters.</x-ui.empty>
        @else
            <x-ui.table caption="Users" min="820px" class="border-t border-border">
                <x-slot:head>
                    <x-ui.th column="name" :sort="$sort" :dir="$dir">Name</x-ui.th>
                    <x-ui.th>Roles</x-ui.th>
                    <x-ui.th>Status</x-ui.th>
                    <x-ui.th column="created_at" :sort="$sort" :dir="$dir">Joined</x-ui.th>
                    <x-ui.th column="last_seen_at" :sort="$sort" :dir="$dir">Last seen</x-ui.th>
                    <x-ui.th><span class="sr-only">Actions</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $u)
                    @php $state = $this->statusOf($u); $manage = UserAdmin::mayManage($me, $u); @endphp
                    <tr wire:key="u-{{ $u->id }}">
                        <td class="py-2 pr-3 pl-[15px]">
                            <button type="button" wire:click="$set('viewing', {{ $u->id }})" class="flex cursor-pointer items-center gap-3 text-left">
                                <span class="grid size-9 flex-none place-items-center rounded-full bg-card-head text-sm font-bold text-muted-foreground">{{ $u->initials() }}</span>
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-link hover:underline">{{ $u->name }} @if ($u->is($me)) <span class="font-normal text-muted-foreground">(you)</span> @endif</span>
                                    <span class="block truncate text-sm text-muted-foreground">{{ $u->email }}</span>
                                </span>
                            </button>
                        </td>
                        <td class="px-3 py-2">
                            <span class="flex flex-wrap gap-1">
                                @foreach ($u->roles as $r)
                                    @php $re = Role::tryFrom($r->name); @endphp
                                    <x-ui.badge :variant="$re?->isAdminLevel() ? 'claim' : 'outline'">{{ $re?->label() ?? $r->name }}</x-ui.badge>
                                @endforeach
                            </span>
                        </td>
                        <td class="px-3 py-2"><x-ui.badge :variant="$statusVariant[$state]">{{ ucfirst($state) }}</x-ui.badge></td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground">{{ $u->created_at?->format('j M Y') }}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground">{{ $u->last_seen_at?->diffForHumans(short: true) ?? 'Never' }}</td>
                        <td class="py-2 pr-[15px] pl-3 text-right">
                            <x-ui.menu label="Actions for {{ $u->name }}">
                                <x-ui.menu-item icon="eye" wire:click="$set('viewing', {{ $u->id }})">Quick view</x-ui.menu-item>
                                @if ($manage && $can['update'])
                                    <x-ui.menu-item icon="shield" wire:click="editRoles({{ $u->id }})">Change roles</x-ui.menu-item>
                                @endif
                                @if ($manage && $can['suspend'])
                                    <x-ui.menu-item :icon="$u->isSuspended() ? 'lock-open' : 'lock'" wire:click="suspend({{ $u->id }}, {{ $u->isSuspended() ? 'false' : 'true' }})"
                                                    :wire:confirm="$u->isSuspended() ? null : 'Suspend '.$u->name.'? They are signed out everywhere and cannot sign in until reactivated.'">
                                        {{ $u->isSuspended() ? 'Reactivate' : 'Suspend' }}
                                    </x-ui.menu-item>
                                @endif
                                @if ($manage && $can['delete'])
                                    <x-ui.menu-item icon="trash-2" danger wire:click="trash({{ $u->id }})" wire:confirm="Move {{ $u->name }} to the trash? They are signed out, and the account can be restored for 30 days.">Move to trash</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
        <x-ui.pager :rows="$rows" />
    </x-ui.card>

    <x-ui.drawer model="viewing" :title="$viewed?->name ?? 'User'">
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
</div>
