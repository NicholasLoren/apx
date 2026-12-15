<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Suspended accounts cannot sign in (T-12); the same message for a wrong password stays generic.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->string('email'))->first();
            if (! $user || ! $user->hasPassword() || ! Hash::check($request->string('password'), $user->password)) {
                return null;
            }
            if ($user->isSuspended()) {
                throw ValidationException::withMessages([Fortify::username() => 'This account is suspended. Write to '.setting('general.support_email').' if you think this is a mistake.']);
            }

            return $user;
        });

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // Auth screens are server-rendered Blade pages built from APX UI.
        Fortify::loginView(fn () => view('auth.login'));
        // Settings → General can close sign-up; invitations still create accounts.
        Fortify::registerView(fn () => setting('general.registration_open') ? view('auth.register') : abort(404));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        // Sign-up and reset emails go to any address typed in: limit them per IP and per address
        // (applied by App\Http\Middleware\ThrottleAccountEmails).
        RateLimiter::for('account-email', fn (Request $request) => [
            Limit::perHour(10)->by('ip:'.$request->ip()),
            Limit::perHour(3)->by('email:'.strtolower((string) $request->input('email'))),
        ]);
    }
}
