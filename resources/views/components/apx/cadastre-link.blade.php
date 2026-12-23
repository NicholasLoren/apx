{{--
    APX · Cadastre link (FR-25). Points people to Uganda's official mining cadastre to check
    a licence; APXTRACT never restates licence status as fact. The address is in
    Settings → Maps and cadastre.
--}}
@if ($url = setting('maps.cadastre_url'))
    <p {{ $attributes->class('flex flex-wrap items-center gap-x-2 gap-y-1 text-sm') }}>
        <x-ui.icon name="landmark" class="size-4 flex-none text-muted-foreground" />
        <span class="text-muted-foreground">{{ __('Licences and licensed areas are on the official register:') }}</span>
        <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold">{{ setting('maps.cadastre_name') ?: __('Mining cadastre') }} <x-ui.icon name="external-link" class="size-3.5" /></a>
        <span class="basis-full text-[13px] text-muted-foreground">{{ __(':app does not confirm licence status. Check it on the register before you trade.', ['app' => config('app.name')]) }}</span>
    </p>
@endif
