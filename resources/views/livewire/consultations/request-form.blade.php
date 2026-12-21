<div>
    @if ($sent)
        <x-ui.alert variant="success" :title="__('Request received')">
            {{ __('A coordinator will call or email you within one working day to confirm the time:value.', ['value' => $fee ? '' : ' and the fee']) }}
        </x-ui.alert>
        <x-ui.button variant="link" class="mt-3" wire:click="$set('sent', false)">{{ __('Send another request') }}</x-ui.button>
    @else
        <form wire:submit="submit" class="@container space-y-3.5" novalidate>
            <x-ui.field :label="__('Full name')" for="c-name" :error="$errors->first('name')">
                <x-ui.input id="c-name" wire:model.live.blur="name" autocomplete="name" :invalid="$errors->has('name')" aria-describedby="c-name-error" />
            </x-ui.field>
            <x-ui.field :label="__('Work email')" for="c-email" :error="$errors->first('email')">
                <x-ui.input id="c-email" type="email" wire:model.live.blur="email" autocomplete="email" :invalid="$errors->has('email')" aria-describedby="c-email-error" />
            </x-ui.field>
            <x-ui.field :label="__('Phone (optional)')" for="c-phone" :error="$errors->first('phone')" :hint="__('If you would rather we call.')">
                <x-ui.phone-input id="c-phone" wire:model.live.blur="phone" :invalid="$errors->has('phone')" />
            </x-ui.field>
            <x-ui.field :label="__('What do you need?')" for="c-service" :error="$errors->first('service')">
                <x-ui.select id="c-service" wire:model.live="service" :placeholder="__('Choose a service')" :options="$services" :invalid="$errors->has('service')" aria-describedby="c-service-error" />
            </x-ui.field>
            <x-ui.field :label="__('Who do you need? (optional)')" for="c-expert" :error="$errors->first('expert')">
                <x-ui.select id="c-expert" wire:model.live="expert" :placeholder="__('Not sure, please advise')" :options="$experts" :invalid="$errors->has('expert')" aria-describedby="c-expert-error" />
            </x-ui.field>
            <x-ui.field :label="__('Project details')" for="c-details" :error="$errors->first('details')">
                <x-ui.textarea id="c-details" wire:model.live.blur="details" :placeholder="__('Mineral, district and what you want to achieve')" :invalid="$errors->has('details')" aria-describedby="c-details-error" />
            </x-ui.field>
            <div class="grid gap-2">
                <p class="text-[15px] font-semibold" id="c-files-label">{{ __('Files (optional)') }}</p>
                <p class="text-[13px] text-muted-foreground" id="c-files-hint">{{ __('Reports, licences, maps or photos: up to :max_files PDFs or images, :document_mb MB each. Only our team and you see them.', ['max_files' => $this::MAX_FILES, 'document_mb' => setting('uploads.document_mb')]) }}</p>
                @if ($files)
                    <ul class="flex flex-wrap gap-2 text-sm">
                        @foreach ($files as $i => $f)
                            <li wire:key="c-file-{{ $i }}" class="flex items-center gap-1.5 rounded border border-border-soft px-2 py-1">{{ Str::limit($f->getClientOriginalName(), 30) }}
                                <button type="button" wire:click="removeFile({{ $i }})" class="grid size-6 cursor-pointer place-items-center text-muted-foreground pointer-coarse:size-11" aria-label="{{ __('Remove :client_original_name', ['client_original_name' => $f->getClientOriginalName()]) }}"><x-ui.icon name="x" /></button></li>
                        @endforeach
                    </ul>
                @endif
                @foreach ($errors->get('files*') as $messages) @foreach ($messages as $message) <p class="text-sm font-semibold text-destructive" role="alert">{{ $message }}</p> @endforeach @endforeach
                @if (count($files) < $this::MAX_FILES)
                    <label class="inline-flex min-h-11 w-fit cursor-pointer items-center gap-2 rounded border border-border bg-card px-3 text-sm font-semibold hover:bg-card-head focus-within:ring-3 focus-within:ring-ring/30">
                        <x-ui.icon name="paperclip" /> <span wire:loading.remove wire:target="files">{{ __('Attach files') }}</span><span wire:loading wire:target="files">{{ __('Uploading…') }}</span>
                        <input type="file" wire:model="files" multiple accept="application/pdf,image/jpeg,image/png,image/webp" class="sr-only" aria-labelledby="c-files-label" aria-describedby="c-files-hint">
                    </label>
                @endif
            </div>
            <div class="grid gap-3.5 @sm:grid-cols-2">
                <x-ui.field :label="__('Preferred date')" for="c-date" :error="$errors->first('date')">
                    <x-ui.input id="c-date" type="date" wire:model.live.blur="date" :min="$firstDay" :max="$lastDay" :invalid="$errors->has('date')" aria-describedby="c-date-error" />
                </x-ui.field>
                <x-ui.field :label="__('Time (').App\Support\Format::city().')'" for="c-time" :error="$errors->first('time')">
                    <x-ui.select id="c-time" wire:model.live="time" :placeholder="__('Choose a time')" :options="array_combine($this::TIMES, $this::TIMES)" :invalid="$errors->has('time')" aria-describedby="c-time-error" />
                </x-ui.field>
            </div>
            <fieldset>
                <legend class="text-[15px] font-semibold">{{ __('How would you like to meet?') }}</legend>
                <div class="flex flex-wrap gap-x-6">
                    @foreach (App\Enums\MeetingMode::cases() as $m)
                        <x-ui.radio :id="'c-mode-'.$m->value" wire:model.live="mode" name="mode" :value="$m->value" :label="$m->label()" />
                    @endforeach
                </div>
            </fieldset>
            @if ($mode === App\Enums\MeetingMode::InPerson->value)
                <x-ui.field :label="__('District')" for="c-district" :error="$errors->first('district')">
                    <x-ui.select id="c-district" wire:model.live="district" :placeholder="__('Choose a district')" :options="$districts" :invalid="$errors->has('district')" aria-describedby="c-district-error" />
                </x-ui.field>
            @endif
            <p class="text-[15px]"><span class="font-semibold">{{ __('Fee:') }}</span> {{ $fee ?: __('we quote it before you confirm.') }}</p>
            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="submit,files">
                <x-ui.icon name="loader-circle" class="animate-spin" wire:loading wire:target="submit" />
                {{ __('Request consultation') }}
            </x-ui.button>
            <p class="text-[13px] text-muted-foreground">
                {{ __('We reply within one working day to confirm the time. We use these details only to answer your request. See our') }} <a href="{{ url('/privacy') }}" class="font-medium text-link underline underline-offset-[3px]">{{ __('privacy notice') }}</a>.
            </p>
        </form>
    @endif
</div>
