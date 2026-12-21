{{--
    APX UI · Password input: show/hide toggle, Caps Lock warning, and with `new`
    a live check of the length rule plus an advisory strength reading.
    Other attributes go to the <input>. Use inside <x-ui.field> with the same id.

    <x-ui.field label="Password" for="password">
        <x-ui.password-input id="password" name="password" new autocomplete="new-password" />
    </x-ui.field>
--}}
@props(['id', 'new' => false, 'invalid' => false, 'min' => 8])

<div x-data="passwordField({ min: {{ (int) $min }}, meter: @js((bool) $new) })" class="space-y-2">
    <div class="relative">
        <x-ui.input :id="$id" type="password" :invalid="$invalid" x-model="value" ::type="shown ? 'text' : 'password'"
                    x-on:keydown="checkCaps($event)" x-on:keyup="checkCaps($event)" x-on:blur="caps = false"
                    class="pr-12" :aria-describedby="trim($attributes->get('aria-describedby').' '.$id.'-caps'.($new ? ' '.$id.'-rules' : ''))"
                    {{ $attributes->except('aria-describedby') }} />
        <button type="button" @click="shown = ! shown" :aria-pressed="shown.toString()" aria-pressed="false" aria-controls="{{ $id }}"
                :aria-label="shown ? 'Hide password' : 'Show password'" aria-label="{{ __('Show password') }}"
                class="absolute inset-y-0 right-0 grid w-11 cursor-pointer place-items-center rounded-r text-muted-foreground hover:text-foreground">
            <x-ui.icon name="eye" class="size-[18px]" x-show="! shown" />
            <x-ui.icon name="eye-off" class="size-[18px]" x-show="shown" x-cloak />
        </button>
    </div>

    <p id="{{ $id }}-caps" x-show="caps" x-cloak aria-live="polite" class="flex items-center gap-1.5 text-sm text-claim">
        <x-ui.icon name="arrow-big-up" class="size-4" /> {{ __('Caps Lock is on') }}
    </p>

    @if ($new)
        <div id="{{ $id }}-rules" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm" aria-live="polite">
            <span class="flex items-center gap-1.5 transition-colors" :class="long ? 'text-up' : 'text-muted-foreground'">
                <x-ui.icon name="circle-check" class="size-4" x-show="long" x-cloak />
                <x-ui.icon name="circle" class="size-4" x-show="! long" />
                {{ __('At least :min characters', ['min' => (int) $min]) }}
            </span>
            <span x-show="value" x-cloak class="flex items-center gap-2 text-muted-foreground">
                <span class="flex gap-1" aria-hidden="true">
                    @foreach ([1, 2, 3] as $bar)
                        <span class="h-1.5 w-6 rounded-full transition-colors duration-300"
                              :class="strength >= {{ $bar }} ? ['', 'bg-down', 'bg-claim', 'bg-up'][strength] : 'bg-border'"></span>
                    @endforeach
                </span>
                <span x-text="strengthLabel"></span>
            </span>
        </div>
    @endif
</div>
