<form wire:submit="save" class="grid max-w-4xl gap-5">
    @foreach (['types' => [__('Listing types'), $typeNames], 'groups' => [__('Mineral groups'), $groupNames]] as $prop => [$heading, $names])
        <x-ui.card :title="$heading" flush>
            <div class="overflow-x-auto">
                <table class="w-full text-[15px]">
                    <thead><tr class="border-b border-border text-left text-sm text-muted-foreground">
                        <th class="px-[15px] py-2 font-semibold">{{ Str::singular($heading) }}</th>
                        @foreach (array_map('__', App\Models\ListingCheck::KINDS) as $kind => $label) <th class="px-3 py-2 text-center font-semibold">{{ $label }}</th> @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($names as $slug => $name)
                            <tr class="border-b border-border-soft last:border-0">
                                <th scope="row" class="px-[15px] py-2 text-left font-semibold">{{ $name }}</th>
                                @foreach (array_map('__', App\Models\ListingCheck::KINDS) as $kind => $label)
                                    <td class="px-3 py-2 text-center">
                                        <input type="checkbox" value="{{ $kind }}" wire:model="{{ $prop }}.{{ $slug }}" aria-label="{{ $name }}: {{ $label }}" class="size-5 accent-[var(--color-primary)]">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endforeach
    <x-ui.card :title="__('Documents a listing must have before it is submitted')" flush>
        <div class="overflow-x-auto">
            <table class="w-full text-[15px]">
                <thead><tr class="border-b border-border text-left text-sm text-muted-foreground">
                    <th class="px-[15px] py-2 font-semibold">{{ __('Listing type') }}</th>
                    @foreach ($documentKinds as $kind => $label) <th class="px-3 py-2 text-center font-semibold">{{ $label }}</th> @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($typeNames as $slug => $name)
                        <tr class="border-b border-border-soft last:border-0">
                            <th scope="row" class="px-[15px] py-2 text-left font-semibold">{{ $name }}</th>
                            @foreach ($documentKinds as $kind => $label)
                                <td class="px-3 py-2 text-center"><input type="checkbox" value="{{ $kind }}" wire:model="documents.{{ $slug }}" aria-label="{{ $name }}: {{ $label }}" class="size-5 accent-[var(--color-primary)]"></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
    <p class="text-sm text-muted-foreground">{{ __('A listing needs the checks of its type plus those of its minerals\' groups. Needed checks not done yet show as "not checked yet" on the listing. Seller identity comes from the seller\'s identity check.') }}</p>
    <div><x-ui.button type="submit">{{ __('Save') }}</x-ui.button></div>
</form>
