{{-- FR-91: milestones, the weekly note and the order's files. The client reads; the team and whoever delivers write. --}}
<section aria-labelledby="pm-h" class="grid gap-5">
    <h2 id="pm-h" class="text-xl font-bold">{{ __('Project workspace') }}</h2>
    <div class="grid gap-5 xl:grid-cols-2">
        <x-ui.card :title="__('Milestones')" flush>
            <ul>
                @forelse ($order->milestones as $m)
                    <li wire:key="ms-{{ $m->id }}" class="flex items-center gap-3 border-b border-border-soft px-[15px] py-2.5 last:border-0">
                        @if ($write)
                            <input type="checkbox" @checked($m->done_at) wire:click="toggle({{ $m->id }})" aria-label="{{ __('Done: :title', ['title' => $m->title]) }}" class="size-5 accent-primary">
                        @else
                            <x-ui.icon :name="$m->done_at ? 'circle-check' : 'circle-dashed'" @class(['size-5', 'text-up' => $m->done_at, 'text-muted-foreground' => ! $m->done_at]) />
                        @endif
                        <span @class(['min-w-0 flex-1', 'text-muted-foreground line-through' => $m->done_at])>{{ $m->title }}</span>
                        @if ($m->due_on) <span @class(['text-sm', 'font-semibold text-destructive' => $m->late(), 'text-muted-foreground' => ! $m->late()])>{{ $m->due_on->apxDate() }}</span> @endif
                        @if ($write) <button type="button" wire:click="removeMilestone({{ $m->id }})" class="cursor-pointer text-muted-foreground hover:text-destructive" aria-label="{{ __('Remove :title', ['title' => $m->title]) }}"><x-ui.icon name="x" class="size-4" /></button> @endif
                    </li>
                @empty
                    <li class="px-[15px] py-3 text-sm text-muted-foreground">{{ __('No milestones yet.') }}</li>
                @endforelse
            </ul>
            @if ($write)
                <form wire:submit="addMilestone" class="grid gap-2 border-t border-border px-[15px] py-3 sm:grid-cols-[minmax(0,1fr)_150px_auto] sm:items-end">
                    <x-ui.field :label="__('Milestone')" for="pm-ms" :error="$errors->first('milestone')"><x-ui.input id="pm-ms" wire:model="milestone" maxlength="160" /></x-ui.field>
                    <x-ui.field :label="__('Due')" for="pm-due" :error="$errors->first('dueOn')"><x-ui.input id="pm-due" type="date" wire:model="dueOn" /></x-ui.field>
                    <x-ui.button type="submit" size="sm" variant="default">{{ __('Add') }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Weekly notes')">
            @if ($write)
                <form wire:submit="saveNote" class="mb-4 grid gap-2">
                    <x-ui.field :label="__('Week of ').$week->apxDate()" for="pm-note" :error="$errors->first('note')" :hint="__('Done this week, next week, anything blocking.')">
                        <x-ui.textarea id="pm-note" wire:model="note" rows="4" maxlength="5000" />
                    </x-ui.field>
                    <div><x-ui.button type="submit" size="sm" variant="default">{{ __('Save the note') }}</x-ui.button></div>
                </form>
            @endif
            @forelse ($order->notes as $n)
                <article wire:key="nt-{{ $n->id }}" class="border-t border-border-soft py-3 first:border-0 first:pt-0">
                    <h3 class="text-sm font-semibold text-muted-foreground">{{ __('Week of :apx_date · :value', ['apx_date' => $n->week_of->apxDate(), 'value' => $n->author?->name ?? 'Someone']) }}</h3>
                    <p class="mt-1 whitespace-pre-line text-[15px]">{{ $n->body }}</p>
                </article>
            @empty
                <p class="text-sm text-muted-foreground">{{ __('No notes yet.') }}</p>
            @endforelse
        </x-ui.card>
    </div>

    @if ($files->isNotEmpty())
        <x-ui.card :title="__('Files')" flush>
            <ul>
                @foreach ($files as $f)
                    <li class="border-b border-border-soft last:border-0"><a href="{{ route('dashboard.service-orders.file', [$order, $f->uuid]) }}" class="flex gap-3 px-[15px] py-2.5"><x-ui.icon name="paperclip" class="size-4 text-muted-foreground" /> {{ $f->name }} <span class="ml-auto text-sm text-muted-foreground">{{ $f->created_at->apxDate() }}</span></a></li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</section>
