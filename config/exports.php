<?php

/*
 * List exports (T-15). "All that match" above `now` rows is prepared in the
 * background (App\Jobs\RunExport) and kept for `keep_days`; no export holds
 * more than `max` rows.
 */
return [
    'now' => (int) env('EXPORT_NOW_ROWS', 5000),
    'max' => (int) env('EXPORT_MAX_ROWS', 100000),
];
