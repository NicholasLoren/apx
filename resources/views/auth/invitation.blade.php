@php
    $role = $invitation?->role;
    $inviter = $invitation?->inviter?->name;
    $title = match ($state) {
        'pending' => $existing ? __('Accept your invitation') : __('Join APXTRACT'),
        'accepted' => 'This invitation was already used',
        'expired' => 'This invitation has expired',
        'revoked' => 'This invitation was withdrawn',
        default => 'This link does not work',
    };
    $lead = match ($state) {
        'pending' => ($inviter ? "{$inviter} invited you" : __('You are invited')).__(' to join as ').$role->label().'. '.$role->describe(),
        'accepted' => 'Invitation links work once. Log in with the account you made.',
        'expired' => 'Links last 7 days. Ask '.($inviter ?? 'whoever invited you').__(' to send it again.'),
        'revoked' => 'Ask '.($inviter ?? 'whoever invited you').__(' if you think this is a mistake.'),
        default => 'Check that you copied the whole link from the email, or ask for a new invitation.',
    };
@endphp

<x-apx.auth-shell :title="$title" :lead="$lead" specimen="lithium">
    @if ($state !== 'pending')
        <x-ui.button href="{{ route('login') }}" size="lg" class="w-full">{{ __('Log in') }}</x-ui.button>
        <p class="mt-4 text-sm text-muted-foreground">{{ __('Or go to') }} <a href="{{ route('home') }}">{{ __('the APXTRACT home page') }}</a>.</p>
    @elseif ($user && $user->email !== $invitation->email)
        <x-ui.alert variant="info">{{ __('You are logged in as') }} <strong>{{ $user->email }}</strong>{{ __('. This invitation is for') }} <strong>{{ $invitation->email }}</strong>.</x-ui.alert>
        <form method="POST" action="{{ route('logout') }}" class="mt-5">
            @csrf
            <x-ui.button type="submit" size="lg" class="w-full">{{ __('Log out to accept') }}</x-ui.button>
        </form>
        <p class="mt-3 text-sm text-muted-foreground">{{ __('Then open the link from the email again.') }}</p>
    @elseif ($existing)
        @if ($user)
            <form method="POST" action="{{ route('invitations.accept', $token) }}" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <p class="text-[15px]">{{ __('Accepting adds the') }} <strong>{{ $role->label() }}</strong> {{ __('role to') }} <strong>{{ $user->email }}</strong>.</p>
                <x-ui.button type="submit" size="lg" class="mt-5 w-full" ::disabled="busy">{{ __('Accept and continue') }}</x-ui.button>
            </form>
        @else
            <x-ui.alert variant="info">{{ __('There is already an account for') }} <strong>{{ $invitation->email }}</strong>{{ __('. Log in to accept.') }}</x-ui.alert>
            @php session()->put('url.intended', route('invitations.show', $token)); @endphp
            <x-ui.button href="{{ route('login') }}" size="lg" class="mt-5 w-full">{{ __('Log in to accept') }}</x-ui.button>
        @endif
    @else
        <form method="POST" action="{{ route('invitations.accept', $token) }}" class="space-y-4 short:space-y-3" novalidate x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <x-ui.field :label="__('Email')" for="email" :hint="__('The address the invitation was sent to.')">
                <x-ui.input id="email" type="email" value="{{ $invitation->email }}" readonly class="bg-card-head" aria-describedby="email-hint" />
            </x-ui.field>
            <x-ui.field :label="__('Full name')" for="name">
                <x-ui.input id="name" name="name" value="{{ old('name', $invitation->name) }}" autocomplete="name" required :invalid="$errors->has('name')" />
            </x-ui.field>
            <x-ui.field :label="__('Password')" for="password">
                <x-ui.password-input id="password" name="password" new autocomplete="new-password" required :invalid="$errors->has('password')" />
            </x-ui.field>
            <x-ui.button type="submit" size="lg" class="w-full short:min-h-11" ::disabled="busy">{{ __('Create account and join') }}</x-ui.button>
            <p class="text-[13px] text-muted-foreground">{{ __('By continuing you agree to our') }} <a href="{{ route('terms') }}">{{ __('terms') }}</a> {{ __('and') }} <a href="{{ route('privacy') }}">{{ __('privacy notice') }}</a>.</p>
        </form>
    @endif
</x-apx.auth-shell>
