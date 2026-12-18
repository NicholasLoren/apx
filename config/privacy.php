<?php

/*
| Retention periods for personal data (docs/06-privacy.md). Applied daily by
| `php artisan apx:prune-personal-data`. Change the record of processing
| activities when you change a value here.
*/

return [

    // Anonymise consultation requests not updated for this many months.
    'consultations_months' => (int) env('PRIVACY_CONSULTATIONS_MONTHS', 24),

    // Clear ip and user_agent on audit rows older than this. The rows stay (NFR-06).
    'audit_network_days' => (int) env('PRIVACY_AUDIT_NETWORK_DAYS', 90),

    // Delete accounts that never verified their email after this many days.
    'unverified_account_days' => (int) env('PRIVACY_UNVERIFIED_ACCOUNT_DAYS', 30),

    // D-10: records in the trash are restorable for this long, then erased.
    'trash_days' => (int) env('PRIVACY_TRASH_DAYS', 30),

    // Invitations (names, emails) are deleted this long after they were used, revoked or expired.
    'invitation_days' => (int) env('PRIVACY_INVITATION_DAYS', 90),

    // In-app notifications (the bell) are deleted this long after they were sent.
    'notification_days' => (int) env('PRIVACY_NOTIFICATION_DAYS', 180),

    /*
    | Cookie consent (D-17). Optional categories are off until the visitor opts in.
    | Bump `version` when categories or their purposes change: everyone is asked again.
    */
    'consent' => [
        'cookie' => 'apx_consent',
        'version' => (int) env('PRIVACY_CONSENT_VERSION', 2),
        'days' => 180,
        // Categories something on the site actually uses; the banner marks the rest "Not used yet".
        'in_use' => ['maps'],
        'categories' => [
            'analytics' => 'Analytics: counts visits and pages anonymously so we can improve the site.',
            'marketing' => 'Marketing: measures campaigns and shows relevant content on other sites.',
            'maps' => 'Maps: shows the atlas map, with map images from OpenStreetMap, which receives your IP address. Sets no cookies.',
        ],
    ],

];
