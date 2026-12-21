<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\Auditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Laravel\Socialite\Contracts\User as RemoteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Sign in, sign up, connect and disconnect with Google or X (D-18).
 *
 * - A provider identity we already know signs its user in.
 * - Otherwise a provider-verified email that matches an account links to it.
 *   An unverified match is refused, so nobody can take over an account by
 *   creating a provider identity with someone else's address.
 * - Otherwise a new Client account is created (D-08: staff are invited).
 * - Staff accounts cannot use provider sign-in: they sign in with email and
 *   password (and 2FA from P3), so a provider account is never a way round it.
 */
class SocialAuthController extends Controller
{
    public function redirect(SocialProvider $provider): SymfonyRedirect
    {
        if (! $provider->configured()) {
            return $this->fail("{$provider->label()} sign-in is not set up yet. Add its client id and secret to .env.");
        }

        return Socialite::driver($provider->value)->redirect();
    }

    public function callback(Request $request, SocialProvider $provider, Auditor $auditor): RedirectResponse
    {
        if ($request->filled('error')) {
            return $this->fail(__('You cancelled signing in with :provider. Choose another way to continue.', ['provider' => $provider->label()]));
        }

        try {
            $remote = Socialite::driver($provider->value)->user();
        } catch (InvalidStateException) {
            return $this->fail('That sign-in took too long. Try again.');
        } catch (Throwable $e) {
            report($e);

            return $this->fail(__('We could not reach :provider. Try again, or use your email.', ['provider' => $provider->label()]));
        }

        $email = Str::lower((string) $remote->getEmail()) ?: null;
        $verified = $email !== null && $this->emailVerified($provider, $remote);

        return Auth::check()
            ? $this->connect($request->user(), $provider, $remote, $email, $auditor)
            : $this->signIn($request, $provider, $remote, $email, $verified);
    }

    public function disconnect(Request $request, SocialProvider $provider, Auditor $auditor): RedirectResponse
    {
        $user = $request->user();
        $account = $user->socialAccounts()->where('provider', $provider->value)->first();

        if ($account && ! $user->hasPassword() && $user->socialAccounts()->count() === 1) {
            return to_route('account')->withErrors(['social' => __('Set a password before you disconnect :provider, so you can still sign in.', ['provider' => $provider->label()])]);
        }

        $account?->delete();
        $auditor->record('user.social_disconnected', $user, ['provider' => $provider->value]);

        return to_route('account')->with('status', "{$provider->label()} is disconnected.");
    }

    private function signIn(Request $request, SocialProvider $provider, RemoteUser $remote, ?string $email, bool $verified): RedirectResponse
    {
        $account = SocialAccount::where('provider', $provider->value)->where('provider_user_id', (string) $remote->getId())->first();
        $user = $account?->user;

        if (! $user && $email) {
            $existing = User::where('email', $email)->first();

            if ($existing && ! $verified) {
                return $this->fail(__('An account with this email already exists. Log in with your password, then connect :provider from your account page.', ['provider' => $provider->label()]));
            }
            // An account whose email was never confirmed may have been opened by someone else
            // with this address; linking would sign the real owner into it (pre-hijacking).
            if ($existing && ! $existing->hasVerifiedEmail()) {
                return $this->fail(__('An account with this email was opened but its email was never confirmed. Use "Forgot password" to take it over with a link sent to this address, then connect ').$provider->label().__(' from your account page.'));
            }
            $user = $existing;
        }

        if (! $user && $email && User::onlyTrashed()->where('email', $email)->exists()) {
            return $this->fail(__('This account was closed by our team. Write to ').setting('general.support_email').__(' to ask about it.'));
        }

        if (! $user && ! $email) {
            return $this->fail(__(':provider did not share an email address with us. Continue with another option, or sign up with your email.', ['provider' => $provider->label()]));
        }

        if ($user?->isSuspended()) {
            return $this->fail(__('This account is suspended. Write to ').setting('general.support_email').__(' if you think this is a mistake.'));
        }

        if ($user?->isTeamMember()) {
            return $this->fail(__('Staff accounts sign in with email and password.'));
        }

        if (! $user && ! setting('general.registration_open')) {
            return $this->fail(__('New accounts are closed for now. If you already have an account, sign in with the email it uses.'));
        }

        $user = DB::transaction(function () use ($user, $provider, $remote, $email, $verified) {
            if (! $user) {
                $user = User::create(['name' => $remote->getName() ?: Str::before($email, '@'), 'email' => $email, 'password' => null]);
                $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();
                $user->assignRole(Role::Client->value); // FR-111: everyone starts as Client
            }

            $user->socialAccounts()->updateOrCreate(
                ['provider' => $provider->value],
                ['provider_user_id' => (string) $remote->getId(), 'email' => $email, 'last_used_at' => now()],
            );

            return $user;
        });

        // Honour two-factor authentication once it is switched on (P3).
        if (Features::enabled(Features::twoFactorAuthentication()) && $user->two_factor_confirmed_at) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return to_route('two-factor.login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home'));
    }

    private function connect(User $user, SocialProvider $provider, RemoteUser $remote, ?string $email, Auditor $auditor): RedirectResponse
    {
        $owner = SocialAccount::where('provider', $provider->value)->where('provider_user_id', (string) $remote->getId())->value('user_id');

        if ($owner && $owner !== $user->id) {
            return to_route('account')->withErrors(['social' => __('That :provider account is already connected to another APXTRACT account.', ['provider' => $provider->label()])]);
        }

        $user->socialAccounts()->updateOrCreate(
            ['provider' => $provider->value],
            ['provider_user_id' => (string) $remote->getId(), 'email' => $email, 'last_used_at' => now()],
        );
        $auditor->record('user.social_connected', $user, ['provider' => $provider->value]);

        return to_route('account')->with('status', "{$provider->label()} is connected. You can now sign in with it.");
    }

    private function emailVerified(SocialProvider $provider, RemoteUser $remote): bool
    {
        $raw = $remote instanceof \Laravel\Socialite\Two\User ? $remote->getRaw() : [];

        return match ($provider) {
            SocialProvider::Google => filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            SocialProvider::X => filled($raw['confirmed_email'] ?? null), // X only returns an email it has confirmed
        };
    }

    private function fail(string $message): RedirectResponse
    {
        return to_route(Auth::check() ? 'account' : 'login')->withErrors(['social' => $message]);
    }
}
