@php use App\Enums\ConsultationStatus; @endphp

<div>
    @if ($notice)
        <x-ui.alert variant="success" role="status" class="mb-4" wire:key="n-{{ md5($notice) }}">{{ $notice }}</x-ui.alert>
    @endif

    <x-ui.card flush>
        <div x-data="{ status: $wire.entangle('status').live }">
            <x-ui.tabs model="status" :selected="$status" :items="$tabs" :counts="$counts" label="Consultation status" controls="consultation-rows" class="border-b border-border px-[7px]" />
        </div>
        <div class="flex flex-wrap items-center gap-3 px-[15px] py-3">
            <x-ui.search id="c-search" label="Search name, email or details" wire:model.live.debounce.300ms="search" />
            <span class="flex-1"></span>
            <span wire:loading class="text-sm text-muted-foreground">Updating…</span>
            @if ($can['export'])
                <x-ui.button variant="default" wire:click="export"><x-ui.icon name="download" /> Export</x-ui.button>
            @endif
        </div>

        <div id="consultation-rows" role="tabpanel">
            @if ($rows->isEmpty())
                <x-ui.empty icon="message-square" :title="$search !== '' ? 'Nothing matches' : 'No consultations here'">
                    @if ($team) New requests from the booking form land in Open. @else Requests you send from the booking form appear here with their status. @endif
                    @unless ($team) <x-slot:action><x-ui.button href="{{ route('book') }}">Book a geologist</x-ui.button></x-slot:action> @endunless
                </x-ui.empty>
            @else
                <x-ui.table caption="Consultations" min="820px" class="border-t border-border">
                    <x-slot:head>
                        <x-ui.th column="created_at" :sort="$sort" :dir="$dir">Received</x-ui.th>
                        <x-ui.th column="name" :sort="$sort" :dir="$dir">{{ $team ? 'From' : 'Request' }}</x-ui.th>
                        <x-ui.th>Service</x-ui.th>
                        <x-ui.th column="status" :sort="$sort" :dir="$dir">Status</x-ui.th>
                        <x-ui.th>{{ $team ? 'Owner' : 'Booked for' }}</x-ui.th>
                    </x-slot:head>
                    @foreach ($rows as $c)
                        @php $late = $c->status === ConsultationStatus::New && $c->created_at->lt(now()->subWeekday()); @endphp
                        <tr wire:key="c-{{ $c->id }}">
                            <td class="py-2.5 pr-3 pl-[15px] whitespace-nowrap">
                                <span class="block">{{ $c->created_at->timezone('Africa/Kampala')->format('j M, H:i') }}</span>
                                @if ($late && $team) <span class="text-xs font-semibold text-destructive">Past 1 working day</span> @endif
                            </td>
                            <td class="max-w-[320px] px-3 py-2.5">
                                <button type="button" wire:click="$set('viewing', {{ $c->id }})" class="block max-w-full cursor-pointer text-left">
                                    <span class="block truncate font-semibold text-link hover:underline">{{ $team ? $c->name : 'Request #'.$c->id }}</span>
                                    <span class="block truncate text-sm text-muted-foreground">{{ $c->details }}</span>
                                </button>
                            </td>
                            <td class="px-3 py-2.5">{{ $c->serviceLabel() }}</td>
                            <td class="px-3 py-2.5"><x-ui.badge :variant="$c->status->badge()">{{ $c->status->label() }}</x-ui.badge></td>
                            <td class="py-2.5 pr-[15px] pl-3 whitespace-nowrap text-muted-foreground">
                                {{ $team ? ($c->assignee?->name ?? 'Unassigned') : ($c->booked_for?->timezone('Africa/Kampala')->format('j M Y, H:i') ?? '—') }}
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </div>
        <x-ui.pager :rows="$rows" />
    </x-ui.card>

    <x-ui.drawer model="viewing" :title="$viewed ? 'Consultation #'.$viewed->id : 'Consultation'" width="560px">
        @if ($viewed)
            <dl class="grid grid-cols-[120px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                <dt class="text-muted-foreground">From</dt><dd>{{ $viewed->name }}<br><a href="mailto:{{ $viewed->email }}">{{ $viewed->email }}</a></dd>
                <dt class="text-muted-foreground">Service</dt><dd>{{ $viewed->serviceLabel() }}</dd>
                <dt class="text-muted-foreground">Received</dt><dd>{{ $viewed->created_at->timezone('Africa/Kampala')->format('j F Y, H:i') }} EAT</dd>
                <dt class="text-muted-foreground">Status</dt><dd><x-ui.badge :variant="$viewed->status->badge()">{{ $viewed->status->label() }}</x-ui.badge></dd>
                @if ($viewed->booked_for)
                    <dt class="text-muted-foreground">Booked for</dt><dd class="font-semibold">{{ $viewed->booked_for->timezone('Africa/Kampala')->format('l j F Y, H:i') }} EAT</dd>
                @endif
            </dl>
            <h3 class="mt-6 text-sm font-semibold text-muted-foreground">Details</h3>
            <p class="mt-1 text-[15px] whitespace-pre-line">{{ $viewed->details }}</p>

            @if ($can['update'] && $team)
                <form wire:submit="save" id="consultation-form" class="mt-6 space-y-4 border-t border-border pt-5">
                    <h3 class="font-bold [font-stretch:100%] tracking-normal">Work on it</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Status" for="c-status">
                            <x-ui.select id="c-status" wire:model.live="form.status" :options="collect(ConsultationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                        </x-ui.field>
                        <x-ui.field label="Owner" for="c-owner">
                            <x-ui.select id="c-owner" wire:model="form.assigned_to" placeholder="Unassigned" :options="$owners->all()" />
                        </x-ui.field>
                    </div>
                    <x-ui.field label="Booked for (Kampala time)" for="c-booked" :error="$errors->first('form.booked_for')" :hint="$form['status'] === 'booked' ? 'The client sees this time.' : null">
                        <x-ui.input id="c-booked" type="datetime-local" wire:model="form.booked_for" :invalid="$errors->has('form.booked_for')" />
                    </x-ui.field>
                    <x-ui.field label="Team notes" for="c-notes" hint="Only the team sees notes." :error="$errors->first('form.notes')">
                        <x-ui.textarea id="c-notes" wire:model="form.notes" rows="4" />
                    </x-ui.field>
                </form>
            @endif
        @endif
        <x-slot:footer>
            @if ($viewed && $can['update'] && $team)
                <x-ui.button type="submit" form="consultation-form" wire:loading.attr="disabled" wire:target="save">Save</x-ui.button>
            @endif
            @if ($viewed && $can['delete'])
                <x-ui.button variant="ghost-danger" class="ml-auto" wire:click="trash({{ $viewed->id }})" wire:confirm="Move consultation #{{ $viewed->id }} to the trash?">Move to trash</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.drawer>
</div>
