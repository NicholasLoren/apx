@php use App\Enums\ConsultationStatus; @endphp

<div>
    @php
        $active = count($services) + count($ownerFilter);
        $pick = fn ($facet, $chosen) => collect($facet)->whereIn(0, $chosen)->pluck(1)->implode(', ');
    @endphp
    <x-ui.data-table id="consultations" :rows="$rows" :columns="array_filter(['service' => __('Service'), 'status' => __('Status'), 'owner' => $team ? __('Owner') : 'Booked for'])"
                     :search="__('Search name, email or details')" :filters="$team ? 2 : 1" :active="$active" :selected="$selected" :export="$this->exportDialog()"
                     :label="__('Consultations')" :sorts="['created_at' => __('Received'), 'name' => $team ? __('Name') : __('Request'), 'status' => __('Status')]" :sorted="$this->sortList()">
        <x-slot:views>
            <x-ui.dt-views model="status" :current="$status" :items="$tabs" :counts="$counts" :label="__('Consultation views')">
                @if ($trashed)
                    <x-slot:after>
                        <a href="{{ route('dashboard.trash', ['type' => 'consultations']) }}" class="inline-flex h-11 flex-none items-center gap-1.5 px-3 font-semibold whitespace-nowrap text-muted-foreground hover:text-foreground hover:no-underline" title="{{ __('Deleted consultations') }}">
                            <x-ui.icon name="trash-2" class="size-4" /> {{ __('Trash') }} <span class="font-mono text-xs font-normal">{{ $trashed }}</span>
                        </a>
                    </x-slot:after>
                @endif
            </x-ui.dt-views>
        </x-slot:views>

        <x-slot:menu>
            @unless ($team) <x-ui.menu-item icon="plus" :href="route('book')">{{ __('Book a consultation') }}</x-ui.menu-item> @endunless
            @if ($trashed) <x-ui.menu-item icon="trash-2" :href="route('dashboard.trash', ['type' => 'consultations'])">{{ __('Open trash') }}</x-ui.menu-item> @endif
        </x-slot:menu>

        @unless ($team)
            <x-slot:actions><x-ui.button size="sm" class="h-[38px]" href="{{ route('book') }}"><x-ui.icon name="plus" /> {{ __('Book a consultation') }}</x-ui.button></x-slot:actions>
        @endunless

        <x-slot:panel>
            <x-ui.dt-facet :label="__('Service')" :active="count($services)">
                @foreach ($serviceFacet as [$value, $name, $n])
                    <x-ui.dt-option wire:model.live="services" value="{{ $value }}" :count="$n" wire:key="f-s-{{ $value }}">{{ $name }}</x-ui.dt-option>
                @endforeach
            </x-ui.dt-facet>
            @if ($team)
                <x-ui.dt-facet :label="__('Owner')" :active="count($ownerFilter)">
                    @foreach ($ownerFacet as [$value, $name, $n])
                        <x-ui.dt-option wire:model.live="ownerFilter" value="{{ $value }}" :count="$n" wire:key="f-o-{{ $value }}">{{ $name }}</x-ui.dt-option>
                    @endforeach
                </x-ui.dt-facet>
            @endif
        </x-slot:panel>

        <x-slot:chips>
            @if ($search !== '') <x-ui.dt-chip :label="__('Search')" wire:click="$set('search', '')">{{ $search }}</x-ui.dt-chip> @endif
            @if ($services) <x-ui.dt-chip :label="__('Service')" wire:click="$set('services', [])">{{ $pick($serviceFacet, $services) }}</x-ui.dt-chip> @endif
            @if ($ownerFilter) <x-ui.dt-chip :label="__('Owner')" wire:click="$set('ownerFilter', [])">{{ $pick($ownerFacet, $ownerFilter) }}</x-ui.dt-chip> @endif
        </x-slot:chips>

        <x-slot:bulk>
            @if ($can['assign']) <x-ui.button size="sm" variant="default" class="h-8" wire:click="$set('assigning', true)"><x-ui.icon name="user-round-check" /> {{ __('Assign to…') }}</x-ui.button> @endif
            @if ($can['export']) <x-ui.button size="sm" variant="default" class="h-8" x-on:click="$wire.openExport(hidden)"><x-ui.icon name="download" /> {{ __('Export') }}</x-ui.button> @endif
            @if ($can['delete'])
                <x-ui.button size="sm" variant="ghost-danger" class="h-8" wire:click="trashSelected" wire:confirm="Move the selected consultations to the trash? They can be restored for {{ setting('retention.trash_days') }} days.">
                    <x-ui.icon name="trash-2" /> {{ __('Move to trash') }}
                </x-ui.button>
            @endif
        </x-slot:bulk>

        @if ($rows->isEmpty())
            @php $filtering = $active || $search !== ''; @endphp
            <x-ui.empty :icon="$filtering ? 'search' : 'message-square'" :title="$filtering ? __('Nothing matches') : __('No consultations here')">
                @if ($filtering) {{ __('Change the search or clear the filters.') }} @elseif ($team) {{ __('New requests from the booking form land in Open.') }} @else {{ __('Requests you send from the booking form appear here with their status.') }} @endif
                <x-slot:action>
                    @if ($filtering) <x-ui.button variant="default" wire:click="clearFilters">{{ __('Clear filters') }}</x-ui.button>
                    @elseif (! $team) <x-ui.button href="{{ route('book') }}">{{ __('Book a consultation') }}</x-ui.button> @endif
                </x-slot:action>
            </x-ui.empty>
        @else
            <x-ui.table :caption="__('Consultations')" min="820px" class="apx-dt-table">
                <x-slot:head>
                    <x-ui.dt-select :ids="$rows->pluck('id')" :selected="$selected" />
                    <x-ui.th column="name" :sort="$sort" :dir="$dir">{{ $team ? __('From') : __('Request') }}</x-ui.th>
                    <x-ui.th data-col="service" filter>{{ __('Service') }}</x-ui.th>
                    <x-ui.th data-col="status" column="status" :sort="$sort" :dir="$dir">{{ __('Status') }}</x-ui.th>
                    <x-ui.th data-col="owner" :filter="$team">{{ $team ? __('Owner') : __('Booked for') }}</x-ui.th>
                    <x-ui.th column="created_at" :sort="$sort" :dir="$dir">{{ __('Received') }}</x-ui.th>
                    <x-ui.th><span class="sr-only">{{ __('Actions') }}</span></x-ui.th>
                </x-slot:head>
                @foreach ($rows as $c)
                    @php $late = $c->status === ConsultationStatus::New && $c->created_at->lt(now()->subWeekday()); @endphp
                    <x-ui.dt-row wire:key="c-{{ $c->id }}" :id="$c->id" :title="'#'.$c->id.' '.($team ? $c->name : $c->serviceLabel())" :selected="$selected">
                        <x-ui.dt-select :id="$c->id" :label="__('Select consultation ').$c->id" />
                        <td class="max-w-[340px] py-2 pr-3 pl-1">
                            <button type="button" wire:click="$set('viewing', {{ $c->id }})" class="block max-w-full cursor-pointer text-left" tabindex="-1">
                                <span class="block truncate font-semibold hover:text-link">{{ $team ? $c->name : 'Request #'.$c->id }}</span>
                                <small class="block truncate text-[13px] text-muted-foreground">#{{ $c->id }} · {{ $c->details }}</small>
                            </button>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap" data-col="service">{{ $c->serviceLabel() }}</td>
                        <td class="px-3 py-2" data-col="status"><x-ui.badge :variant="$c->status->badge()">{{ $c->status->label() }}</x-ui.badge></td>
                        <td class="px-3 py-2 whitespace-nowrap text-muted-foreground" data-col="owner">
                            {{ $team ? ($c->assignee?->name ?? 'Unassigned') : ($c->booked_for?->apxDateTime() ?? '—') }}
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="block">{{ $c->created_at->timezone(setting('formats.timezone'))->format('j M, '.setting('formats.time')) }}</span>
                            @if ($late && $team) <span class="text-xs font-semibold text-destructive">{{ __('Past 1 working day') }}</span> @endif
                        </td>
                        <td class="py-2 pr-3 pl-1 text-right">
                            <x-ui.menu :label="__('Actions for consultation :id', ['id' => $c->id])">
                                <x-ui.menu-item icon="eye" key="Enter" wire:click="$set('viewing', {{ $c->id }})">{{ __('Quick view') }}</x-ui.menu-item>
                                <x-ui.menu-item icon="arrow-right" key="O" :href="route('dashboard.consultations.show', $c)">{{ __('Open page') }}</x-ui.menu-item>
                                @if ($team && $can['update'] && auth()->user()->mayOn('consultations.update', $c))
                                    @if ($c->assigned_to !== auth()->id()) <x-ui.menu-item icon="user-round-check" wire:click="assignToMe({{ $c->id }})">{{ __('Assign to me') }}</x-ui.menu-item> @endif
                                    @if ($next = $c->status->next())
                                        <x-ui.menu-item icon="arrow-right" wire:click="advance({{ $c->id }})">{{ __('Mark as :value', ['value' => mb_strtolower($next->label())]) }}</x-ui.menu-item>
                                    @elseif ($c->status === ConsultationStatus::Qualified)
                                        <x-ui.menu-item icon="calendar" wire:click="$set('viewing', {{ $c->id }})">{{ __('Book a time…') }}</x-ui.menu-item>
                                    @endif
                                @endif
                                <x-ui.menu-item icon="link" :copy="route('dashboard.consultations.show', $c)">{{ __('Copy link') }}</x-ui.menu-item>
                                @if (auth()->user()->mayOn('consultations.delete', $c))
                                    <hr class="my-1.5 border-border-soft">
                                    <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash({{ $c->id }})" wire:confirm="Move consultation #{{ $c->id }} to the trash?">{{ __('Move to trash') }}</x-ui.menu-item>
                                @endif
                            </x-ui.menu>
                        </td>
                    </x-ui.dt-row>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.data-table>

    <x-ui.drawer model="viewing" :title="$viewed ? 'Consultation #'.$viewed->id : __('Consultation')" :sub="$viewed ? ($team ? $viewed->name.' · ' : '').$viewed->serviceLabel() : null" :ids="$rows->pluck('id')" width="560px">
        @if ($viewed)
            <dl class="grid grid-cols-[120px_1fr] gap-x-4 gap-y-2.5 text-[15px]">
                <dt class="text-muted-foreground">{{ __('From') }}</dt><dd>{{ $viewed->name }}<br><a href="mailto:{{ $viewed->email }}">{{ $viewed->email }}</a></dd>
                <dt class="text-muted-foreground">{{ __('Service') }}</dt><dd>{{ $viewed->serviceLabel() }}</dd>
                @if ($viewed->expert) <dt class="text-muted-foreground">{{ __('Professional') }}</dt><dd>{{ $viewed->expertLabel() }}</dd> @endif
                @if ($viewed->preferred_at) <dt class="text-muted-foreground">{{ __('Preferred time') }}</dt><dd>{{ $viewed->preferredTime() }}</dd> @endif
                @if ($viewed->mode) <dt class="text-muted-foreground">{{ __('Meeting') }}</dt><dd>{{ $viewed->meeting() }}</dd> @endif
                @if ($viewed->fee_shown) <dt class="text-muted-foreground">{{ __('Fee shown') }}</dt><dd>{{ $viewed->fee_shown }}</dd> @endif
                <dt class="text-muted-foreground">{{ __('Received') }}</dt><dd>{{ $viewed->created_at->apxDateTime() }} {{ App\Support\Format::zone($viewed->created_at) }}</dd>
                <dt class="text-muted-foreground">{{ __('Status') }}</dt><dd><x-ui.badge :variant="$viewed->status->badge()">{{ $viewed->status->label() }}</x-ui.badge></dd>
                @if ($viewed->booked_for)
                    <dt class="text-muted-foreground">{{ __('Booked for') }}</dt><dd class="font-semibold">{{ $viewed->booked_for->timezone(setting('formats.timezone'))->format('l j F Y, '.setting('formats.time')) }} {{ App\Support\Format::zone() }}</dd>
                @endif
            </dl>
            <h3 class="mt-6 text-sm font-semibold text-muted-foreground">{{ __('Details') }}</h3>
            <p class="mt-1 text-[15px] whitespace-pre-line">{{ $viewed->details }}</p>

            @if ($can['update'] && $team)
                <form wire:submit="save" id="consultation-form" class="mt-6 space-y-4 border-t border-border pt-5">
                    <h3 class="font-bold [font-stretch:100%] tracking-normal">{{ __('Work on it') }}</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field :label="__('Status')" for="c-status">
                            <x-ui.select id="c-status" wire:model.live="form.status" :options="collect(ConsultationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                        </x-ui.field>
                        <x-ui.field :label="__('Owner')" for="c-owner">
                            <x-ui.select id="c-owner" wire:model="form.assigned_to" :placeholder="__('Unassigned')" :options="$owners->all()" />
                        </x-ui.field>
                    </div>
                    <x-ui.field :label="__('Booked for (Kampala time)')" for="c-booked" :error="$errors->first('form.booked_for')" :hint="$form['status'] === 'booked' ? __('The client sees this time and is emailed when it is set or moves.') : null">
                        <x-ui.input id="c-booked" type="datetime-local" wire:model="form.booked_for" :invalid="$errors->has('form.booked_for')" />
                    </x-ui.field>
                    <x-ui.field :label="__('Team notes')" for="c-notes" :hint="__('Only the team sees notes.')" :error="$errors->first('form.notes')">
                        <x-ui.textarea id="c-notes" wire:model="form.notes" rows="4" />
                    </x-ui.field>
                </form>
            @endif
        @endif
        <x-slot:footer>
            @if ($viewed) <x-ui.button size="sm" variant="default" href="{{ route('dashboard.consultations.show', $viewed) }}" wire:navigate>{{ __('Open page') }} <x-ui.icon name="arrow-right" /></x-ui.button> @endif
            @if ($viewed && $can['update'] && $team)
                <x-ui.button type="submit" form="consultation-form" wire:loading.attr="disabled" wire:target="save">{{ __('Save') }}</x-ui.button>
            @endif
            @if ($viewed && $can['delete'])
                <x-ui.button variant="ghost-danger" class="ml-auto" wire:click="trash({{ $viewed->id }})" wire:confirm="Move consultation #{{ $viewed->id }} to the trash?">{{ __('Move to trash') }}</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.drawer>

    @if ($can['assign'])
        <x-ui.modal model="assigning" :title="__('Assign ').(count($selected) === 1 ? __('1 consultation') : count($selected).' consultations')">
            <form wire:submit="assignSelected" id="assign-form">
                <x-ui.field :label="__('Team member')" for="assign-to" :error="$errors->first('assignTo')">
                    <x-ui.select id="assign-to" wire:model="assignTo" :placeholder="__('Choose a person')" :options="$owners->all()" :invalid="$errors->has('assignTo')" />
                </x-ui.field>
            </form>
            <x-slot:footer>
                <x-ui.button variant="default" wire:click="$set('assigning', false)">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" form="assign-form">{{ __('Assign') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
