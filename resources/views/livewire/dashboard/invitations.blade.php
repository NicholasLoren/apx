<div @class(['grid items-start gap-6', 'xl:grid-cols-[minmax(0,1fr)_340px]' => $roles])>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="xl:col-span-2" wire:key="notice-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif
    @error('invitation')
        <x-ui.alert variant="danger" role="alert" class="xl:col-span-2">{{ $message }}</x-ui.alert>
    @enderror
    <x-ui.card flush>
        <div x-data="{ status: $wire.entangle('status').live }">
            <x-ui.tabs model="status" :selected="$status" :items="['pending' => 'Pending', 'all' => 'All']" :counts="$counts"
                       label="Invitation status" controls="invitation-rows" class="border-b border-border px-[7px]" />
        </div>

        <div class="flex flex-wrap items-center gap-3 border-b border-border px-[15px] py-3">
            <label for="inv-search" class="sr-only">Search invitations</label>
            <div class="relative w-full max-w-sm">
                <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <x-ui.input id="inv-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search by email or name" class="pl-9" />
            </div>
            <span wire:loading class="text-sm text-muted-foreground">Updating…</span>
        </div>

        <div id="invitation-rows" role="tabpanel" class="overflow-x-auto">
            @if ($rows->isEmpty())
                <div class="px-[15px] py-12 text-center">
                    <x-ui.icon name="mail" class="mx-auto size-8 text-muted-foreground" />
                    <p class="mt-3 font-semibold">{{ $search !== '' ? 'No invitations match "'.$search.'"' : ($status === 'pending' ? 'No pending invitations' : 'No invitations yet') }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        @if ($roles) Invite staff, admins or professionals with the form. They choose their own password. @else Invitations your team sends will show here. @endif
                    </p>
                </div>
            @else
                <table class="w-full min-w-[720px] text-[15px]">
                    <caption class="sr-only">Invitations</caption>
                    <thead>
                        <tr class="bg-card-head text-left text-sm text-muted-foreground">
                            <th scope="col" class="px-[15px] py-2.5 font-semibold">Email</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Role</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Status</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Invited by</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Sent</th>
                            <th scope="col" class="px-[15px] py-2.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $inv)
                            @php
                                $state = $inv->status();
                                $variant = ['pending' => 'primary', 'accepted' => 'success', 'expired' => 'outline', 'revoked' => 'danger'][$state];
                            @endphp
                            <tr wire:key="inv-{{ $inv->id }}" class="border-t border-border-soft align-middle">
                                <td class="max-w-[300px] px-[15px] py-2.5">
                                    <span class="block truncate font-semibold">{{ $inv->email }}</span>
                                    @if ($inv->name) <span class="block truncate text-sm text-muted-foreground">{{ $inv->name }}</span> @endif
                                </td>
                                <td class="px-3 py-2.5"><x-ui.badge :variant="$inv->role->isAdminLevel() ? 'claim' : 'outline'">{{ $inv->role->label() }}</x-ui.badge></td>
                                <td class="px-3 py-2.5">
                                    <x-ui.badge :variant="$variant">{{ ucfirst($state) }}</x-ui.badge>
                                    @if ($state === 'pending')
                                        <span class="mt-0.5 block text-xs whitespace-nowrap text-muted-foreground">{{ trans_choice(':count day left|:count days left', max(1, (int) ceil(now()->diffInDays($inv->expires_at)))) }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-muted-foreground">{{ $inv->inviter?->name ?? 'Removed user' }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-muted-foreground"><time datetime="{{ $inv->sent_at->toIso8601String() }}" title="{{ $inv->sent_at->format('j M Y, H:i') }}">{{ $inv->sent_at->diffInMinutes() < 1 ? 'Just now' : $inv->sent_at->diffForHumans(short: true) }}</time></td>
                                <td class="px-[15px] py-2.5 text-right whitespace-nowrap">
                                    @if (in_array($state, ['pending', 'expired'], true) && in_array($inv->role, $roles, true))
                                        <x-ui.button size="sm" variant="default" wire:click="resend({{ $inv->id }})" wire:loading.attr="disabled" wire:target="resend({{ $inv->id }})">
                                            <x-ui.icon name="send" /> Resend
                                        </x-ui.button>
                                    @endif
                                    @if ($state === 'pending' && $canRevoke)
                                        <x-ui.button size="sm" variant="ghost-danger" wire:click="revoke({{ $inv->id }})"
                                                     wire:confirm="Revoke the invitation to {{ $inv->email }}? Its link stops working.">Revoke</x-ui.button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        @if ($rows->hasPages())
            <x-slot:footer>
                <span class="text-sm text-muted-foreground">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}</span>
                <span class="flex gap-2">
                    <x-ui.button size="sm" variant="default" wire:click="previousPage" :disabled="$rows->onFirstPage()">Previous</x-ui.button>
                    <x-ui.button size="sm" variant="default" wire:click="nextPage" :disabled="! $rows->hasMorePages()">Next</x-ui.button>
                </span>
            </x-slot:footer>
        @endif
    </x-ui.card>

    @if ($roles)
        <x-ui.card title="Invite someone" class="xl:sticky xl:top-20">
            <form wire:submit="send" class="space-y-4" novalidate>
                <x-ui.field label="Email" for="inv-email" :error="$errors->first('email')">
                    <x-ui.input id="inv-email" type="email" wire:model="email" autocomplete="off" :invalid="$errors->has('email')" required />
                </x-ui.field>
                <x-ui.field label="Name" for="inv-name" hint="Optional. Used to greet them in the email." :error="$errors->first('name')">
                    <x-ui.input id="inv-name" wire:model="name" autocomplete="off" />
                </x-ui.field>
                <x-ui.field label="Role" for="inv-role" :error="$errors->first('role')">
                    <x-ui.select id="inv-role" wire:model.live="role" placeholder="Choose a role" :invalid="$errors->has('role')">
                        @foreach ($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                @if ($picked = App\Enums\Role::tryFrom($role))
                    <p class="rounded border border-border-soft bg-card-head px-3 py-2 text-sm text-muted-foreground">{{ $picked->describe() }}</p>
                @endif
                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="send">
                    <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="send" />
                    Send invitation
                </x-ui.button>
                <p class="text-sm text-muted-foreground">The link works once and expires after 7 days. They set their own password.</p>
            </form>
        </x-ui.card>
    @endif
</div>
