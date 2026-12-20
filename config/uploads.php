<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Virus scanning (NFR-05)
    |--------------------------------------------------------------------------
    | Every file uploaded to a form is scanned before anything keeps it.
    | "clamav" streams it to a clamd daemon; "none" skips the scan. Off by
    | default, because shared hosting (Hostinger) cannot run clamd: turning it
    | on there would refuse every upload. While it is off, Settings → Uploads
    | says so. Check the scanner with `php artisan apx:uploads:check`.
    */
    'scan' => [
        'driver' => env('UPLOAD_SCAN', 'none'),

        'clamav' => [
            'socket' => env('CLAMAV_SOCKET', 'unix:///var/run/clamav/clamd.ctl'),
            'timeout' => (float) env('CLAMAV_TIMEOUT', 30),
        ],

        // When the scanner cannot answer, refuse the upload (false) or keep it and log an error (true).
        'fail_open' => (bool) env('UPLOAD_SCAN_FAIL_OPEN', false),
    ],

];
