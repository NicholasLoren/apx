<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Format;
use App\Support\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped: queue workers (Horizon) get a fresh copy for every job, so a change made in
        // the dashboard applies to the next export or email without restarting them.
        $this->app->scoped(Settings::class);
    }

    public function boot(): void
    {
        // D-07: a super admin passes every check. The only role-name check in the app.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);

        // Settings saved in the dashboard override the matching config values.
        $this->app->make(Settings::class)->applyToConfig();
        Queue::before(fn () => $this->app->make(Settings::class)->applyToConfig());

        // $date->apxDate(), $date->apxDateTime(): in the formats chosen in Settings.
        Carbon::macro('apxDate', fn () => Format::date($this));
        Carbon::macro('apxDateTime', fn () => Format::dateTime($this));
    }
}
