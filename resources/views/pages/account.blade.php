<x-layouts::app :title="__('Your account')" noindex>
    <x-apx.page-header :title="__('Your account')" :lead="__('Manage your profile, password and data.')" />

    <div class="mx-auto grid max-w-[1240px] items-start gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-2">
        <x-ui.card :title="__('Profile')">
            <livewire:account.avatar />
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-6 space-y-5 border-t border-border-soft pt-6">
                @csrf
                @method('PUT')
                <x-ui.field :label="__('Full name')" for="name" :error="$errors->updateProfileInformation->first('name')">
                    <x-ui.input id="name" name="name" :value="old('name', $user->name)" required autocomplete="name" />
                </x-ui.field>
                <x-ui.field :label="__('Email')" for="email" :error="$errors->updateProfileInformation->first('email')"
                            :hint="__('Changing your email asks you to verify the new address.')">
                    <x-ui.input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="email" />
                </x-ui.field>
                <div>
                    <p class="mb-2 text-sm font-medium">{{ __('Roles') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($user->getRoleNames() as $role)
                            <x-ui.badge variant="success">{{ ucfirst($role) }}</x-ui.badge>
                        @empty
                            <x-ui.badge>{{ __('None') }}</x-ui.badge>
                        @endforelse
                    </div>
                </div>
                <x-ui.button type="submit">{{ __('Save profile') }}</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid content-start gap-6">
            <x-ui.card :title="$user->hasPassword() ? __('Password') : __('Set a password')">
                @unless ($user->hasPassword())
                    <p class="mb-5 text-[15px] text-muted-foreground">{{ __('You joined with :value. Add a password to also log in with your email.', ['value' => $user->socialAccounts->map(fn ($a) => $a->provider->label())->join(' and ') ?: 'a sign-in provider']) }}</p>
                @endunless
                <form method="POST" action="{{ route('user-password.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    @if ($user->hasPassword())
                        <x-ui.field :label="__('Current password')" for="current_password" :error="$errors->updatePassword->first('current_password')">
                            <x-ui.password-input id="current_password" name="current_password" required autocomplete="current-password"
                                                 :invalid="$errors->updatePassword->has('current_password')" aria-describedby="current_password-error" />
                        </x-ui.field>
                    @endif
                    <x-ui.field :label="__('New password')" for="password" :error="$errors->updatePassword->first('password')">
                        <x-ui.password-input id="password" name="password" new required autocomplete="new-password"
                                             :invalid="$errors->updatePassword->has('password')" aria-describedby="password-error" />
                    </x-ui.field>
                    <x-ui.button type="submit">{{ $user->hasPassword() ? __('Change password') : __('Set password') }}</x-ui.button>
                </form>
            </x-ui.card>

            @if (setting('sms.enabled'))
                <x-ui.card :title="__('Text messages')" :description="__('Get important updates on your phone as well as by email.')">
                    <livewire:account.text-messages />
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Sign-in methods')" :description="__('Log in with Google or X as well as your email.')" flush>
                @error('social')
                    <div class="px-[15px] pt-3"><x-ui.alert variant="danger" role="alert">{{ $message }}</x-ui.alert></div>
                @enderror
                <ul>
                    @foreach (\App\Enums\SocialProvider::cases() as $provider)
                        @php $linked = $user->socialAccounts->firstWhere('provider', $provider); @endphp
                        <li class="flex flex-wrap items-center gap-3 border-b border-border-soft px-[15px] py-3 last:border-0">
                            <span class="grid size-10 place-items-center rounded border border-border bg-card"><x-apx.brand-logo :brand="$provider->value" /></span>
                            <span class="min-w-0 flex-1">
                                <b class="block">{{ $provider->label() }}</b>
                                <span class="block truncate text-sm text-muted-foreground">
                                    {{ $linked ? __('Connected').($linked->email ? ' as '.$linked->email : '') : __('Not connected') }}
                                </span>
                            </span>
                            @if ($linked)
                                <form method="POST" action="{{ route('social.disconnect', $provider) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="default" size="sm">{{ __('Disconnect') }}</x-ui.button>
                                </form>
                            @elseif ($provider->configured() || app()->isLocal())
                                <x-ui.button :href="route('social.redirect', $provider)" variant="default" size="sm">{{ __('Connect') }}</x-ui.button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>

    <section aria-labelledby="your-data" class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12">
        <h2 id="your-data" class="mb-1 text-xl font-bold">{{ __('Your data') }}</h2>
        <p class="mb-4 text-[15px] text-muted-foreground">
            {{ __('What we hold and why is in our') }} <a href="{{ route('privacy') }}" class="font-medium text-link underline underline-offset-[3px]">{{ __('privacy notice') }}</a>.
        </p>
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card :title="__('Download my data')" level="h3">
                <livewire:account.download-data />
            </x-ui.card>
            <x-ui.card :title="__('Delete my account')" level="h3">
                <livewire:account.delete-account />
            </x-ui.card>
        </div>
    </section>
</x-layouts::app>
