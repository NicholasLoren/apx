<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retention schedule (config/privacy.php, docs/06-privacy.md).
Schedule::command('apx:prune-personal-data')->dailyAt('03:15')->withoutOverlapping()->onOneServer();
