<div>
    @if ($sent)
        <x-ui.alert variant="success" title="Request received">
            A coordinator will call or email you within one working day to confirm the time{{ $fee ? '' : ' and the fee' }}.
        </x-ui.alert>
        <x-ui.button variant="link" class="mt-3" wire:click="$set('sent', false)">Send another request</x-ui.button>
    @else
        <form wire:submit="submit" class="@container space-y-3.5" novalidate>
            <x-ui.field label="Full name" for="c-name" :error="$errors->first('name')">
                <x-ui.input id="c-name" wire:model.live.blur="name" autocomplete="name" :invalid="$errors->has('name')" aria-describedby="c-name-error" />
            </x-ui.field>
            <x-ui.field label="Work email" for="c-email" :error="$errors->first('email')">
                <x-ui.input id="c-email" type="email" wire:model.live.blur="email" autocomplete="email" :invalid="$errors->has('email')" aria-describedby="c-email-error" />
            </x-ui.field>
            <x-ui.field label="What do you need?" for="c-service" :error="$errors->first('service')">
                <x-ui.select id="c-service" wire:model.live="service" placeholder="Choose a service" :options="$services" :invalid="$errors->has('service')" aria-describedby="c-service-error" />
            </x-ui.field>
            <x-ui.field label="Who do you need? (optional)" for="c-expert" :error="$errors->first('expert')">
                <x-ui.select id="c-expert" wire:model.live="expert" placeholder="Not sure, please advise" :options="$experts" :invalid="$errors->has('expert')" aria-describedby="c-expert-error" />
            </x-ui.field>
            <x-ui.field label="Project details" for="c-details" :error="$errors->first('details')">
                <x-ui.textarea id="c-details" wire:model.live.blur="details" placeholder="Mineral, district and what you want to achieve" :invalid="$errors->has('details')" aria-describedby="c-details-error" />
            </x-ui.field>
            <div class="grid gap-3.5 @sm:grid-cols-2">
                <x-ui.field label="Preferred date" for="c-date" :error="$errors->first('date')">
                    <x-ui.input id="c-date" type="date" wire:model.live.blur="date" :min="$firstDay" :max="$lastDay" :invalid="$errors->has('date')" aria-describedby="c-date-error" />
                </x-ui.field>
                <x-ui.field :label="'Time ('.App\Support\Format::city().')'" for="c-time" :error="$errors->first('time')">
                    <x-ui.select id="c-time" wire:model.live="time" placeholder="Choose a time" :options="array_combine($this::TIMES, $this::TIMES)" :invalid="$errors->has('time')" aria-describedby="c-time-error" />
                </x-ui.field>
            </div>
            <fieldset>
                <legend class="text-[15px] font-semibold">How would you like to meet?</legend>
                <div class="flex flex-wrap gap-x-6">
                    @foreach (App\Enums\MeetingMode::cases() as $m)
                        <x-ui.radio :id="'c-mode-'.$m->value" wire:model.live="mode" name="mode" :value="$m->value" :label="$m->label()" />
                    @endforeach
                </div>
            </fieldset>
            @if ($mode === App\Enums\MeetingMode::InPerson->value)
                <x-ui.field label="District" for="c-district" :error="$errors->first('district')">
                    <x-ui.select id="c-district" wire:model.live="district" placeholder="Choose a district" :options="$districts" :invalid="$errors->has('district')" aria-describedby="c-district-error" />
                </x-ui.field>
            @endif
            <p class="text-[15px]"><span class="font-semibold">Fee:</span> {{ $fee ?: 'we quote it before you confirm.' }}</p>
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="submit">
                <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="submit" />
                Request consultation
            </x-ui.button>
            <p class="text-[13px] text-muted-foreground">
                We reply within one working day to confirm the time. We use these details only to answer your request.
                See our <a href="{{ url('/privacy') }}" class="font-medium text-link underline underline-offset-[3px]">privacy notice</a>.
            </p>
        </form>
    @endif
</div>
