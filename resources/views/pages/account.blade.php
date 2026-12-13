<x-layouts::app title="Your account" noindex>
    <x-apx.page-header title="Your account" lead="Manage your profile and password." />

    <div class="mx-auto grid max-w-6xl gap-6 px-4 pb-12 sm:px-6 lg:grid-cols-2">
        <x-ui.card title="Profile">
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-ui.field label="Full name" for="name" :error="$errors->updateProfileInformation->first('name')">
                    <x-ui.input id="name" name="name" :value="old('name', $user->name)" required autocomplete="name" />
                </x-ui.field>
                <x-ui.field label="Email" for="email" :error="$errors->updateProfileInformation->first('email')"
                            hint="Changing your email asks you to verify the new address.">
                    <x-ui.input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="email" />
                </x-ui.field>
                <div>
                    <p class="mb-2 text-sm font-medium">Roles</p>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($user->getRoleNames() as $role)
                            <x-ui.badge variant="success">{{ ucfirst($role) }}</x-ui.badge>
                        @empty
                            <x-ui.badge>None</x-ui.badge>
                        @endforelse
                    </div>
                </div>
                <x-ui.button type="submit">Save profile</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Password">
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-ui.field label="Current password" for="current_password" :error="$errors->updatePassword->first('current_password')">
                    <x-ui.input id="current_password" name="current_password" type="password" required autocomplete="current-password" />
                </x-ui.field>
                <x-ui.field label="New password" for="password" :error="$errors->updatePassword->first('password')">
                    <x-ui.input id="password" name="password" type="password" required autocomplete="new-password" />
                </x-ui.field>
                <x-ui.field label="Confirm new password" for="password_confirmation">
                    <x-ui.input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
                </x-ui.field>
                <x-ui.button type="submit">Change password</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts::app>
