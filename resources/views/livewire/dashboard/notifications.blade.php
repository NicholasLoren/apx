<div class="grid gap-4">
    <div class="flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded border border-border bg-card p-0.5" role="group" aria-label="{{ __('Show') }}">
            @foreach (['all' => 'All', 'unread' => 'Unread'] as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" aria-pressed="{{ $show === $key ? 'true' : 'false' }}"
                        class="h-9 cursor-pointer rounded-[3px] px-3.5 text-sm font-semibold text-muted-foreground hover:text-foreground aria-pressed:bg-card-head aria-pressed:text-foreground">
                    {{ $label }}@if ($key === 'unread' && $unread) <span class="ml-1 font-mono">{{ $unread }}</span>@endif
                </button>
            @endforeach
        </div>
        <span class="flex-1"></span>
        @if ($unread)
            <x-ui.button size="sm" variant="default" wire:click="markAllRead"><x-ui.icon name="check-check" /> {{ __('Mark all as read') }}</x-ui.button>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <x-ui.empty icon="bell-off" :title="$show === 'unread' ? __('Nothing unread') : __('No notifications yet')">
            <p class="text-muted-foreground">{{ __('Enquiries on your listings, moderation decisions and finished exports show up here.') }}</p>
        </x-ui.empty>
    @else
        <x-ui.card flush>
            <ul>
                @foreach ($notifications as $n)
                    @php $d = $n->data; @endphp
                    <li wire:key="n-{{ $n->id }}" class="group flex items-start gap-3 border-b border-border-soft px-4 py-3 last:border-0 {{ $n->read_at ? '' : 'bg-card-head/60' }}">
                        <span class="mt-0.5 grid size-9 flex-none place-items-center rounded-full bg-card-head text-muted-foreground" aria-hidden="true">
                            <x-ui.icon :name="$d['icon'] ?? 'bell'" class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <button type="button" wire:click="open('{{ $n->id }}')" class="cursor-pointer text-left text-[15px] text-foreground hover:text-link hover:underline {{ $n->read_at ? '' : 'font-bold' }}">
                                @unless ($n->read_at) <span class="sr-only">{{ __('Unread:') }}</span> @endunless{{ $d['title'] ?? 'Notification' }}
                            </button>
                            @if ($d['body'] ?? null) <p class="truncate text-sm text-muted-foreground">{{ $d['body'] }}</p> @endif
                            <p class="mt-0.5 text-[13px] text-muted-foreground"><time datetime="{{ $n->created_at->toIso8601String() }}" title="{{ $n->created_at->apxDateTime() }}">{{ $n->created_at->diffForHumans() }}</time></p>
                        </div>
                        @unless ($n->read_at) <span class="mt-2 size-2.5 flex-none rounded-full bg-primary" aria-hidden="true"></span> @endunless
                        <div class="flex flex-none gap-1">
                            <button type="button" wire:click="toggleRead('{{ $n->id }}')" class="grid size-9 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-card-head hover:text-foreground"
                                    aria-label="{{ $n->read_at ? __('Mark as unread') : __('Mark as read') }}: {{ $d['title'] ?? '' }}" title="{{ $n->read_at ? __('Mark as unread') : __('Mark as read') }}">
                                <x-ui.icon :name="$n->read_at ? 'mail' : 'mail-open'" class="size-4" />
                            </button>
                            <button type="button" wire:click="delete('{{ $n->id }}')" class="grid size-9 cursor-pointer place-items-center rounded text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                    aria-label="{{ __('Delete: :value', ['value' => $d['title'] ?? '']) }}" title="{{ __('Delete') }}">
                                <x-ui.icon name="x" class="size-4" />
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
        <x-ui.pager :rows="$notifications" :sizes="false" />
    @endif
</div>
