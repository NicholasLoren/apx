<x-apx.auth-shell title="Create your account" specimen="copper"
    lead="Free for buyers, investors and researchers. Professionals and sellers request their role inside."
    :switch="['Already have an account?', 'Log in', route('login')]">
    <x-slot:stand>
        <p class="font-semibold text-white">With an account you can</p>
        <ul class="mt-2 grid gap-1.5">
            @foreach (['Book a consultation and follow the work', 'Ask sellers about ore, tailings and claims', 'List material once your ID is checked'] as $item)
                <li class="flex gap-2.5"><x-ui.icon name="check" class="mt-1 size-4 flex-none text-up" /> {{ $item }}</li>
            @endforeach
        </ul>
    </x-slot:stand>

    <x-apx.social-sign-in verb="sign up" />

    <form method="POST" action="{{ route('register') }}" class="space-y-4 short:space-y-3" novalidate
          x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-ui.field label="Full name" for="name">
            <x-ui.input id="name" name="name" :value="old('name')" required autocomplete="name"
                        :invalid="$errors->has('name')" aria-describedby="name-error" />
        </x-ui.field>

        <x-ui.field label="Email" for="email" x-data="emailSuggest">
            <x-ui.input id="email" name="email" type="email" :value="old('email')" required autocomplete="email" inputmode="email" spellcheck="false"
                        :invalid="$errors->has('email')" aria-describedby="email-suggest email-error" x-on:blur="check($el.value)" x-ref="email" />
            <p id="email-suggest" x-show="suggestion" x-cloak aria-live="polite" class="text-sm text-muted-foreground">
                Did you mean <button type="button" class="cursor-pointer font-semibold text-link underline-offset-4 hover:underline" @click="apply($refs.email)" x-text="suggestion"></button>?
            </p>
        </x-ui.field>

        <x-ui.field label="Password" for="password">
            <x-ui.password-input id="password" name="password" new required autocomplete="new-password"
                                 :invalid="$errors->has('password')" aria-describedby="password-error" />
        </x-ui.field>

        <x-ui.button type="submit" size="lg" class="w-full short:min-h-11" ::disabled="busy">
            <x-ui.icon name="loader-circle" class="animate-spin" x-show="busy" x-cloak />
            Create account
        </x-ui.button>

        <p class="text-[13px] text-muted-foreground">
            By continuing you agree to our <a href="{{ route('terms') }}">terms</a> and <a href="{{ route('privacy') }}">privacy notice</a>.
        </p>
    </form>
</x-apx.auth-shell>
