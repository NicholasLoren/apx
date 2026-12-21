@php
    use App\Enums\ConsultationStatus;
    $steps = [ConsultationStatus::New, ConsultationStatus::Qualified, ConsultationStatus::Booked, ConsultationStatus::Completed];
    $at = $c->status === ConsultationStatus::Lost ? -1 : array_search($c->status, $steps, true);
    $dl = 'grid grid-cols-[150px_minmax(0,1fr)] gap-x-4 gap-y-3 text-[15px] max-sm:grid-cols-1 max-sm:gap-y-0.5 [&>dt]:text-muted-foreground max-sm:[&>dd]:mb-2.5';
@endphp

<div>
    <x-ui.record :title="'#'.$c->id.' '.($team ? $c->name : $c->serviceLabel())" :sub="$team ? $c->serviceLabel() : __('Received ').$c->created_at->apxDate()"
                 one="consultation" :tabs="$tabs" :tab="$tab" :position="$near ? [$near[0], $near[1]] : null"
                 :prev="$near && $near[2] ? route('dashboard.consultations.show', $near[2]) : null" :next="$near && $near[3] ? route('dashboard.consultations.show', $near[3]) : null">
        <x-slot:labels>
            <x-ui.badge :variant="$c->status->badge()">{{ $c->status->label() }}</x-ui.badge>
            @if ($team) <x-ui.badge variant="outline">{{ $c->assignee?->name ?? 'Unassigned' }}</x-ui.badge> @endif
        </x-slot:labels>
        <x-slot:actions>
            @if ($can['update'] && $c->assigned_to !== auth()->id()) <x-ui.button size="sm" variant="default" class="h-[38px]" wire:click="assignToMeHere"><x-ui.icon name="user-round-check" /> {{ __('Assign to me') }}</x-ui.button> @endif
            @if ($can['update'] && ($next = $c->status->next())) <x-ui.button size="sm" class="h-[38px]" wire:click="advanceHere"><x-ui.icon name="arrow-right" /> {{ __('Mark as :value', ['value' => mb_strtolower($next->label())]) }}</x-ui.button> @endif
        </x-slot:actions>
        <x-slot:more>
            @if ($can['update'] && $c->assigned_to !== auth()->id()) <x-ui.menu-item icon="user-round-check" wire:click="assignToMeHere">{{ __('Assign to me') }}</x-ui.menu-item> @endif
            @if ($can['update'] && ($next = $c->status->next())) <x-ui.menu-item icon="arrow-right" wire:click="advanceHere">{{ __('Mark as :value', ['value' => mb_strtolower($next->label())]) }}</x-ui.menu-item> @endif
            @if ($team) <x-ui.menu-item icon="mail" :copy="$c->email">{{ __('Copy email') }}</x-ui.menu-item> @endif
            <x-ui.menu-item icon="link" :copy="route('dashboard.consultations.show', $c)">{{ __('Copy link') }}</x-ui.menu-item>
            @if ($can['delete'])
                <hr class="my-1.5 border-border-soft">
                <x-ui.menu-item icon="trash-2" key="Del" danger wire:click="trash" wire:confirm="Move consultation #{{ $c->id }} to the trash?">{{ __('Move to trash') }}</x-ui.menu-item>
            @endif
        </x-slot:more>

        @if ($tab === 'overview')
            <ol class="mb-5 grid grid-cols-4 gap-1" aria-label="{{ __('Progress') }}">
                @foreach ($steps as $i => $s)
                    <li @class(['border-t-4 pt-1.5 text-xs', 'border-primary' => $at !== -1 && $i <= $at, 'border-border-soft text-muted-foreground' => $at === -1 || $i > $at, 'font-bold' => $i === $at])
                        @if ($i === $at) aria-current="step" @endif>{{ $s->label() }}</li>
                @endforeach
            </ol>
            @if ($at === -1) <x-ui.alert variant="info" class="mb-5">{{ __('Marked as lost: the client did not go ahead.') }}</x-ui.alert> @endif
            <dl class="{{ $dl }}">
                @if ($team) <dt>{{ __('From') }}</dt><dd>{{ $c->name }} · <a href="mailto:{{ $c->email }}">{{ $c->email }}</a>@if ($c->phone) · <a href="tel:{{ $c->phone }}">{{ App\Support\Format::phone($c->phone) }}</a>@endif</dd> @endif
                <dt>{{ __('Service') }}</dt><dd>{{ $c->serviceLabel() }}</dd>
                @if ($c->expert) <dt>{{ __('Professional') }}</dt><dd>{{ $c->expertLabel() }}</dd> @endif
                @if ($c->preferred_at) <dt>{{ __('Preferred time') }}</dt><dd>{{ $c->preferredTime() }}</dd> @endif
                @if ($c->mode) <dt>{{ __('Meeting') }}</dt><dd>{{ $c->meeting() }}</dd> @endif
                @if ($c->fee_shown) <dt>{{ __('Fee shown') }}</dt><dd>{{ $c->fee_shown }}</dd> @endif
                <dt>{{ __('Received') }}</dt><dd>{{ $c->created_at->apxDateTime() }} {{ App\Support\Format::zone($c->created_at) }}</dd>
                @if ($team) <dt>{{ __('Owner') }}</dt><dd>{{ $c->assignee?->name ?? 'Unassigned' }}</dd> @endif
                <dt>{{ __('Booked for') }}</dt><dd @class(['font-semibold' => $c->booked_for])>{{ $c->booked_for ? $c->booked_for->timezone(setting('formats.timezone'))->format('l j F Y, '.setting('formats.time')).' '.App\Support\Format::zone() : __('Not booked yet') }}</dd>
            </dl>
            <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">{{ __('Request') }}</h2>
            <p class="mt-1.5 max-w-[75ch] text-[15px] whitespace-pre-line">{{ $c->details }}</p>
            @if ($c->getMedia('files')->isNotEmpty())
                <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">{{ __('Files') }}</h2>
                <ul class="mt-1.5 grid gap-1.5 text-[15px]">
                    @foreach ($c->getMedia('files') as $file)
                        <li><a href="{{ route('dashboard.consultations.file', [$c, $file->uuid]) }}" @if (str_starts_with($file->mime_type, 'image/')) target="_blank" @endif class="inline-flex items-center gap-2 text-link underline underline-offset-[3px]">
                            <x-ui.icon :name="str_starts_with($file->mime_type, 'image/') ? 'image' : 'file-text'" /> {{ $file->name }}.{{ $file->extension }}</a>
                            <span class="text-sm text-muted-foreground">{{ $file->human_readable_size }}</span></li>
                    @endforeach
                </ul>
            @endif

            @if ($can['update'])
                <form wire:submit="save" class="mt-6 grid gap-4 border-t border-border pt-5" novalidate>
                    <h2 class="text-base font-bold [font-stretch:100%] tracking-normal">{{ __('Work on it') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field :label="__('Status')" for="c-status">
                            <x-ui.select id="c-status" wire:model.live="form.status" :options="collect(ConsultationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
                        </x-ui.field>
                        <x-ui.field :label="__('Owner')" for="c-owner" :error="$errors->first('form.assigned_to')">
                            <x-ui.select id="c-owner" wire:model="form.assigned_to" :placeholder="__('Unassigned')" :options="$owners->all()" />
                        </x-ui.field>
                    </div>
                    <x-ui.field :label="__('Booked for (Kampala time)')" for="c-booked" :error="$errors->first('form.booked_for')" :hint="$form['status'] === 'booked' ? __('The client sees this time.') : null">
                        <x-ui.input id="c-booked" type="datetime-local" wire:model="form.booked_for" :invalid="$errors->has('form.booked_for')" class="sm:max-w-xs" />
                    </x-ui.field>
                    <x-ui.field :label="__('Team notes')" for="c-notes" :hint="__('Only the team sees notes.')" :error="$errors->first('form.notes')">
                        <x-ui.textarea id="c-notes" wire:model="form.notes" rows="4" />
                    </x-ui.field>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save"><x-ui.icon name="check" /> {{ __('Save changes') }}</x-ui.button>
                        <span wire:dirty class="flex items-center gap-2 text-sm font-semibold text-claim"><span class="size-2 rounded-full bg-claim"></span> {{ __('Unsaved changes') }}</span>
                    </div>
                </form>
            @elseif ($team && $c->notes)
                <h2 class="mt-6 text-base font-bold [font-stretch:100%] tracking-normal">{{ __('Team notes') }}</h2>
                <p class="mt-1.5 text-[15px] whitespace-pre-line">{{ $c->notes }}</p>
            @endif
        @elseif ($tab === 'activity')
            @include('livewire.dashboard.partials.activity')
        @endif

        <x-slot:side>
            @if ($team)
                <x-ui.card :title="__('Client')">
                    <div class="flex items-center gap-3">
                        <x-ui.avatar :user="$c->user" :name="$c->name" class="size-10 text-sm" />
                        <span class="min-w-0">
                            @if ($can['client']) <a href="{{ route('dashboard.users.show', $c->user) }}" wire:navigate class="block truncate font-semibold">{{ $c->name }}</a>
                            @else <b class="block truncate font-semibold">{{ $c->name }}</b> @endif
                            <small class="block truncate text-[13px] text-muted-foreground">{{ $c->user ? __('Has an account') : __('No account') }} · {{ $c->email }}</small>
                        </span>
                    </div>
                </x-ui.card>
            @endif
            @if ($c->serviceOrder)
                <x-ui.card :title="__('Service order')">
                    <a href="{{ route('dashboard.service-orders.show', $c->serviceOrder) }}" class="font-mono font-semibold">{{ $c->serviceOrder->reference }}</a>
                    <x-ui.badge :variant="$c->serviceOrder->status->badge()" class="ml-2">{{ $c->serviceOrder->status->label() }}</x-ui.badge>
                </x-ui.card>
            @elseif ($team && auth()->user()->grant('service-orders.update') === App\Enums\Scope::All && in_array($c->status, [App\Enums\ConsultationStatus::Qualified, App\Enums\ConsultationStatus::Booked, App\Enums\ConsultationStatus::Completed], true))
                <x-ui.card :title="__('Turn into an order')">
                    <form wire:submit="convert" class="grid gap-3">
                        @error('convert') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
                        <x-ui.field :label="__('Kind')" for="cv-type" :error="$errors->first('type')">
                            <x-ui.select id="cv-type" wire:model="orderType" :options="App\Models\ServiceOrder::TYPES" />
                        </x-ui.field>
                        <x-ui.field :label="__('Title')" for="cv-title" :error="$errors->first('title')">
                            <x-ui.input id="cv-title" wire:model="orderTitle" maxlength="160" />
                        </x-ui.field>
                        <x-ui.field :label="__('What is asked')" for="cv-req" :hint="__('The client sees this.')" :error="$errors->first('requirements')">
                            <x-ui.textarea id="cv-req" wire:model="orderRequirements" rows="4" maxlength="10000" />
                        </x-ui.field>
                        <x-ui.button type="submit"><x-ui.icon name="briefcase" /> {{ __('Open the order') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
            <x-ui.card :title="__('Record')">
                <dl class="grid grid-cols-[90px_1fr] gap-y-2 text-sm [&>dt]:text-muted-foreground">
                    <dt>{{ __('Created') }}</dt><dd>{{ $c->created_at->apxDate() }}</dd>
                    <dt>{{ __('Updated') }}</dt><dd>{{ $c->updated_at->diffForHumans() }}</dd>
                    <dt>{{ __('Deleted') }}</dt><dd>{{ __('No. Deleting keeps it in the trash for :trash_days days.', ['trash_days' => setting('retention.trash_days')]) }}</dd>
                </dl>
            </x-ui.card>
        </x-slot:side>
    </x-ui.record>
</div>
