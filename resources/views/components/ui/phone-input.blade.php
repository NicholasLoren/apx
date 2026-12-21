{{--
    APX UI · Phone number input. Pick the country (flag and dialling code, searchable, with the
    countries from Settings at the top), then type the number; it is formatted as you type and
    checked when you leave the field. Livewire receives one international number
    (+256772123456). Validate it on the server with the `phone` rule.

    <x-ui.phone-input id="phone" wire:model.live.blur="phone" :invalid="$errors->has('phone')" />
--}}
@props(['id', 'invalid' => false, 'country' => null, 'disabled' => false])

@php
    $countries = collect(App\Support\Settings\Countries::all())->map(fn ($c, $code) => ['code' => $code, 'name' => $c['name'], 'dial' => $c['dial']])->values();
    $country ??= setting('formats.phone_country', 'UG');
    $preferred = setting('formats.phone_countries', []);
@endphp

<div {{ $attributes->whereStartsWith('wire:model') }} x-modelable="value"
     x-data="phoneInput({ preferred: @js($preferred), country: @js($country), id: @js($id), text: @js(['country' => __('Country: :name, +:dial. Change'), 'invalid' => __('Check the number: it does not look like a :country number.')]) })"
     @click.outside="open && close(false)" @keydown.escape.stop="open && close()"
     {{ $attributes->whereDoesntStartWith('wire:model')->class('relative') }}>
    <div @class(['flex h-11 w-full rounded border bg-card shadow-inset transition-[border-color,box-shadow] duration-150 focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20',
                 'border-destructive ring-3 ring-destructive/20' => $invalid, 'border-input' => ! $invalid, 'opacity-70' => $disabled])
         :class="problem && '!border-destructive ring-3 !ring-destructive/20'">
        <button type="button" id="{{ $id }}-country" @click="toggle()" @keydown.arrow-down.prevent="show()" @disabled($disabled)
                aria-haspopup="listbox" :aria-expanded="open.toString()" aria-controls="{{ $id }}-list"
                :aria-label="text.country.replace(':name', current.name).replace(':dial', current.dial)"
                class="flex flex-none cursor-pointer items-center gap-1.5 rounded-l border-r border-border bg-card-head px-2.5 text-[15px] hover:bg-muted focus:outline-none focus-visible:ring-3 focus-visible:ring-ring/30">
            <img :src="flags[country] ?? ''" x-show="flags[country]" alt="" width="20" height="15" class="h-[15px] w-5 rounded-[2px] object-cover shadow-[0_0_0_1px_rgb(0_0_0/0.12)]">
            <span class="tabular-nums" x-text="'+' + current.dial"></span>
            <x-ui.icon name="chevron-down" class="size-4 text-muted-foreground" />
        </button>
        <input type="tel" id="{{ $id }}" autocomplete="tel-national" inputmode="tel" :value="national"
               @input="type($event)" @blur="check(); $root.dispatchEvent(new Event('blur')); $root.dispatchEvent(new Event('change'))"
               @disabled($disabled) @if ($invalid) aria-invalid="true" @endif :aria-invalid="(!! problem || @js((bool) $invalid)).toString()"
               aria-describedby="{{ $id }}-problem"
               class="h-full min-w-0 flex-1 rounded-r bg-transparent px-3 text-base text-foreground tabular-nums placeholder:text-muted-foreground focus:outline-none disabled:cursor-not-allowed">
    </div>
    {{-- The country list as data, read once by the script: faster than a long x-data expression (T-04). --}}
    <script type="application/json" id="{{ $id }}-countries">@json($countries)</script>
    <p id="{{ $id }}-problem" x-show="problem" x-text="problem" x-cloak class="mt-1.5 text-sm font-semibold text-destructive" role="alert"></p>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms
         class="absolute top-[calc(100%+4px)] left-0 z-40 w-[min(340px,calc(100vw-32px))] rounded border border-border bg-card shadow-panel">
        <div class="border-b border-border p-2">
            <input type="search" id="{{ $id }}-search" x-model="query" @input="active = 0" placeholder="{{ __('Search countries or codes') }}" autocomplete="off"
                   role="combobox" aria-expanded="true" aria-controls="{{ $id }}-list" :aria-activedescendant="`{{ $id }}-opt-${active}`" aria-label="{{ __('Search countries') }}"
                   @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="list[active] && pick(list[active])"
                   class="h-9 w-full rounded border border-input bg-card px-2.5 text-[15px] focus:border-ring focus:outline-none focus:ring-3 focus:ring-ring/20">
        </div>
        <ul id="{{ $id }}-list" role="listbox" aria-label="{{ __('Countries') }}" class="max-h-72 overflow-y-auto py-1">
            {{-- Built only while open: about 245 rows, kept out of the page's start-up work (T-04). --}}
            <template x-for="(c, i) in (open ? list : [])" :key="c.code">
                <li :id="`{{ $id }}-opt-${i}`" role="option" :aria-selected="(c.code === country).toString()"
                    @click="pick(c)" @mousemove="active = i"
                    :class="[i === active ? 'bg-card-head' : '', c.lastTop ? 'border-b border-border-soft' : '']"
                    class="flex cursor-pointer items-center gap-2.5 px-3 py-2 text-[15px]">
                    <img :src="flags[c.code] ?? ''" alt="" width="20" height="15" loading="lazy" class="h-[15px] w-5 flex-none rounded-[2px] object-cover shadow-[0_0_0_1px_rgb(0_0_0/0.12)]">
                    <span class="min-w-0 flex-1 truncate" x-text="c.name"></span>
                    <span class="text-muted-foreground tabular-nums" x-text="'+' + c.dial"></span>
                    <x-ui.icon name="check" class="size-4 text-link" x-show="c.code === country" />
                </li>
            </template>
            <li x-show="open && ! list.length" class="px-3 py-2 text-sm text-muted-foreground">{{ __('No country matches.') }}</li>
        </ul>
    </div>
</div>
