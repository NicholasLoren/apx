@php
    use App\Enums\Ability;
    use App\Enums\Permission;
    use App\Enums\Resource;
    use App\Enums\Role;
    use App\Enums\Scope;
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-6 lg:grid-cols-[300px_minmax(0,1fr)]">
    <x-ui.card :title="__('Roles')" flush>
        <ul>
            @foreach ($roles as $role)
                @php $r = Role::tryFrom($role->name); @endphp
                <li>
                    <button type="button" wire:click="$set('selected', @js($role->name))" @if ($role->is($current)) aria-current="true" @endif
                            @class([
                                'relative flex w-full cursor-pointer items-center gap-3 border-b border-border-soft px-[15px] py-3 text-left',
                                'bg-link/8 before:absolute before:inset-y-0 before:left-0 before:w-[3px] before:bg-link' => $role->is($current),
                                'hover:bg-card-head' => ! $role->is($current),
                            ])>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold">{{ $r?->label() ?? $role->name }}</span>
                            <span class="block text-sm text-muted-foreground">
                                {{ trans_choice(':count person|:count people', $role->users_count) }}
                                @if ($r === Role::SuperAdmin || $role->permissions->contains('name', Permission::TeamMember->value)) {{ __('· team') }} @endif
                            </span>
                        </span>
                        @if ($r === Role::SuperAdmin)
                            <x-ui.icon name="lock" :label="__('Cannot be edited')" class="size-4 text-muted-foreground" />
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <x-ui.card flush>
        <x-slot:heading>
            <h2 class="text-base font-bold [font-stretch:100%] tracking-normal">{{ $enum?->label() ?? $current->name }}</h2>
            <span class="ml-auto text-sm text-muted-foreground">
                @if ($locked) {{ __('Passes every check. Cannot be edited.') }}
                @elseif ($canEdit) {{ __('Changes apply at once and are recorded in the audit log.') }}
                @else {{ __('Read only. Only a super admin can change roles.') }}
                @endif
            </span>
        </x-slot:heading>

        @if ($enum)
            <p class="px-[15px] pt-3 text-[15px]">{{ $enum->describe() }}</p>
        @endif

        @if ($locked)
            <div class="px-[15px] py-6">
                <x-ui.alert variant="info">{{ __('Super admins can do everything, including managing admins and roles. Keep at least two people in this role, and add them with') }} <code class="font-mono text-sm">php artisan apx:make-admin --super</code>.</x-ui.alert>
            </div>
        @else
            @if ($canEdit)
                <p class="px-[15px] pt-1.5 text-sm text-muted-foreground">{{ __('Select a cell to change it:') }} <strong class="text-foreground">—</strong> {{ __('none,') }} <strong class="text-foreground">{{ __('Own') }}</strong> {{ __('only their own records,') }} <strong class="text-foreground">{{ __('All') }}</strong> {{ __('every record.') }}</p>
            @endif

            <div class="mt-3 overflow-x-auto focus-visible:outline-offset-[-2px]" tabindex="0" role="region" aria-label="{{ __('Permissions table, scrolls sideways on small screens') }}" wire:loading.class="opacity-60" wire:target="cycle,toggle">
                <table class="w-full min-w-[760px] text-[15px]">
                    <caption class="sr-only">{{ __('Permissions of :value by resource', ['value' => $enum?->label() ?? $current->name]) }}</caption>
                    <thead>
                        <tr class="border-y border-border bg-card-head text-left text-sm text-muted-foreground">
                            <th scope="col" class="px-[15px] py-2.5 font-semibold">{{ __('Resource') }}</th>
                            @foreach (Ability::cases() as $ability)
                                <th scope="col" class="px-1.5 py-2.5 text-center font-semibold" title="{{ $ability->describe() }}">{{ $ability->label() }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (Resource::cases() as $resource)
                            <tr class="border-b border-border-soft">
                                <th scope="row" class="px-[15px] py-2 text-left font-semibold">{{ $resource->label() }}</th>
                                @foreach (Ability::cases() as $ability)
                                    <td class="px-1.5 py-2 text-center">
                                        @if ($resource->supports($ability))
                                            @php
                                                $scope = $grants[$resource->key($ability)] ?? null;
                                                $text = $scope?->label() ?? '—';
                                                $name = "{$ability->label()} {$resource->label()}: ".($scope ? $scope->label() : 'none');
                                                $cls = match ($scope) {
                                                    Scope::All => 'border-transparent bg-up text-up-foreground',
                                                    Scope::Own => 'border-up bg-card text-up',
                                                    null => 'border-border bg-card text-muted-foreground',
                                                };
                                            @endphp
                                            @if ($canEdit)
                                                <button type="button" wire:click="cycle('{{ $resource->value }}', '{{ $ability->value }}')" aria-label="{{ __(':name. Change', ['name' => $name]) }}"
                                                        class="h-8 w-[58px] cursor-pointer rounded-full border text-[13px] font-bold transition-colors hover:border-ring {{ $cls }}">{{ $text }}</button>
                                            @else
                                                <span class="inline-grid h-8 w-[58px] place-items-center rounded-full border text-[13px] font-bold {{ $cls }}" aria-label="{{ $name }}" role="img">{{ $text }}</span>
                                            @endif
                                        @else
                                            <span class="text-border" aria-label="{{ __('Does not apply') }}" role="img">·</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @foreach (['Special permissions' => fn ($p) => ! str_starts_with($p->value, 'settings.'), 'Settings' => fn ($p) => str_starts_with($p->value, 'settings.')] as $heading => $in)
            <h3 class="px-[15px] pt-6 pb-2 text-base font-bold [font-stretch:100%] tracking-normal">{{ $heading }}</h3>
            <ul class="pb-2">
                @foreach (array_filter(Permission::cases(), $in) as $permission)
                    @php $on = isset($grants[$permission->value]); @endphp
                    <li class="flex items-center gap-3 border-t border-border-soft px-[15px] py-0.5">
                        <label for="perm-{{ $permission->value }}" class="flex min-h-11 flex-1 cursor-pointer items-center gap-3 text-[15px]">
                            <input type="checkbox" id="perm-{{ $permission->value }}" @checked($on) @disabled(! $canEdit)
                                   wire:click="toggle('{{ $permission->value }}')" class="size-[18px] accent-link">
                            {{ $permission->label() }}
                        </label>
                        <code class="font-mono text-sm text-muted-foreground max-sm:hidden">{{ $permission->value }}</code>
                    </li>
                @endforeach
            </ul>
            @endforeach
        @endif
    </x-ui.card>
</div>
