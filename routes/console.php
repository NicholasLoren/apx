<?php

use App\Models\Export;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retention schedule (config/privacy.php, docs/06-privacy.md).
Schedule::command('apx:prune-personal-data')->dailyAt('03:15')->withoutOverlapping()->onOneServer();

// Background exports (T-15): delete files and rows once they expire.
Schedule::command('model:prune', ['--model' => [Export::class]])->dailyAt('03:30')->withoutOverlapping()->onOneServer();

// FR-75: exchange orders whose inspection window ended without a dispute complete on their own.
Schedule::command('apx:orders:complete-inspected')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();

// FR-86: pay-by reminders on exchange orders.
// FR-80: payments whose Pesapal notification never arrived.
Schedule::command('apx:payments:check')->everyTenMinutes()->withoutOverlapping()->onOneServer()->when(fn () => (bool) setting('payments.enabled'));
Schedule::command('apx:prices:fetch')->everyFiveMinutes()->withoutOverlapping()->onOneServer()->when(fn () => (bool) setting('prices.feeds_enabled'));
// T-22: keeps the Meilisearch index current while it is turned on.
Schedule::command('apx:search:sync')->everyFiveMinutes()->withoutOverlapping()->onOneServer()->when(fn () => setting('search.engine') === 'meilisearch');
// FR-123: new articles from the news sources go to the review queue; each source is asked every few hours.
Schedule::command('apx:news:fetch')->everyFifteenMinutes()->withoutOverlapping()->onOneServer()->when(fn () => (bool) setting('news.feeds_enabled'));
Schedule::command('apx:kyc:expiries')->dailyAt('08:00')->withoutOverlapping()->onOneServer();
Schedule::command('apx:orders:payment-reminders')->hourly()->withoutOverlapping()->onOneServer();

// NFR-07: daily encrypted backup; once a week, check the newest one can be read back.
Schedule::command('apx:backup --scheduled')->dailyAt(config('backup.time'))->withoutOverlapping()->onOneServer()->when(fn () => config('backup.enabled'));
Schedule::command('apx:backup:restore latest --check')->weeklyOn(0, '05:00')->withoutOverlapping()->onOneServer()->when(fn () => config('backup.enabled'));

// NFR-05: if the virus scanner stops, uploads are refused; this puts it in the error log within the hour.
Schedule::command('apx:uploads:check')->hourly()->withoutOverlapping()->onOneServer()->when(fn () => config('uploads.scan.driver') !== 'none');
