<?php

namespace App\Providers;

use App\Models\District;
use App\Models\Listing;
use App\Models\Mineral;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Service;
use App\Models\User;
use App\Support\Format;
use App\Support\Search\Meilisearch;
use App\Support\Settings\Settings;
use App\Support\Uploads\ClamAv;
use App\Support\Uploads\NoScanner;
use App\Support\Uploads\UploadGuard;
use App\Support\Uploads\VirusScanner;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped: queue workers (Horizon) get a fresh copy for every job, so a change made in
        // the dashboard applies to the next export or email without restarting them.
        $this->app->scoped(Settings::class);

        // NFR-05: the virus scanner chosen in config/uploads.php.
        $this->app->bind(VirusScanner::class, fn () => match (config('uploads.scan.driver')) {
            'clamav' => new ClamAv(config('uploads.scan.clamav.socket'), config('uploads.scan.clamav.timeout')),
            'none' => new NoScanner,
            default => throw new InvalidArgumentException('Unknown UPLOAD_SCAN driver ['.config('uploads.scan.driver').'].'),
        });
    }

    public function boot(): void
    {
        // D-07: a super admin passes every check. The only role-name check in the app.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);

        // T-22: any change to something search shows marks the Meilisearch index stale; the scheduler rebuilds it.
        foreach ([Mineral::class, Service::class, Listing::class, Profile::class, District::class, Page::class] as $model) {
            Event::listen(["eloquent.saved: $model", "eloquent.deleted: $model"], fn () => Meilisearch::touch());
        }

        // T-04: scripts are not needed for the first paint (the pages are rendered on the server),
        // so on slow networks the CSS and fonts come first and the script after.
        $lowForScripts = fn (string $src, string $url) => str_ends_with($url, '.js') ? ['fetchpriority' => 'low'] : [];
        Vite::useScriptTagAttributes($lowForScripts);
        Vite::usePreloadTagAttributes($lowForScripts);

        // Settings saved in the dashboard override the matching config values.
        $this->app->make(Settings::class)->applyToConfig();
        Queue::before(fn () => $this->app->make(Settings::class)->applyToConfig());

        // Never email a .test address (RFC 2606): the demo accounts and demo
        // enquiries use them, and the bounces would hurt the domain's sending.
        Event::listen(NotificationSending::class, function (NotificationSending $event) {
            $to = $event->channel === 'mail' ? ($event->notifiable->routeNotificationFor('mail', $event->notification) ?? null) : null;
            $addresses = is_array($to) ? array_map(fn ($k, $v) => is_string($k) ? $k : $v, array_keys($to), $to) : [$to];

            return collect($addresses)->filter()->contains(fn ($a) => str_ends_with(strtolower((string) $a), '.test')) ? false : null;
        });

        // `clean`: the file passed the virus scan (NFR-05). Every form upload gets it (Settings::applyToConfig).
        Validator::extendImplicit('clean', function (string $attribute, mixed $value, array $parameters, ValidatorContract $validator) {
            $message = $this->app->make(UploadGuard::class)->check($value);
            if ($message !== null) {
                $validator->setCustomMessages([$attribute.'.clean' => $message]);
            }

            return $message === null;
        });

        // $date->apxDate(), $date->apxDateTime(): in the formats chosen in Settings.
        Carbon::macro('apxDate', fn () => Format::date($this));
        Carbon::macro('apxDateTime', fn () => Format::dateTime($this));
    }
}
