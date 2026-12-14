<x-layouts::app title="Your account" noindex>
    <x-apx.page-header title="Your account" lead="Manage your profile, password and data." />

    <div class="mx-auto grid max-w-[1240px] gap-6 px-[max(16px,3vw)] pb-12 lg:grid-cols-2">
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

    <section aria-labelledby="your-data" class="mx-auto max-w-[1240px] px-[max(16px,3vw)] pb-12">
        <h2 id="your-data" class="mb-1 text-xl font-bold">Your data</h2>
        <p class="mb-4 text-[15px] text-muted-foreground">
            What we hold and why is in our <a href="{{ url('/privacy') }}" class="font-medium text-primary hover:underline">privacy notice</a>.
        </p>
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Download my data" level="h3">
                <livewire:account.download-data />
            </x-ui.card>
            <x-ui.card title="Delete my account" level="h3">
                <livewire:account.delete-account />
            </x-ui.card>
        </div>
    </section>
</x-layouts::app>
