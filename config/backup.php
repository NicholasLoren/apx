<?php

/*
 * Daily encrypted backups (NFR-07, docs/07-deployment.md).
 * Each backup is one file: the database dump and the uploaded files, gzipped
 * and encrypted with BACKUP_KEY. Keep a copy of the key off the server: without
 * it a backup cannot be read, and with it anyone holding a backup can read it.
 */
return [
    // Daily at `time`, by the scheduler. Off: no automatic backups (deploy.sh still dumps before migrating).
    'enabled' => (bool) env('BACKUP_ENABLED', true),
    'time' => env('BACKUP_TIME', '02:30'),

    // "base64:…", made by `php artisan apx:backup:key` (deploy.sh sets one on the next deploy).
    'key' => env('BACKUP_KEY'),

    // Where the files go on this server (outside the web root), and for how many days.
    'path' => env('BACKUP_PATH', storage_path('backups')),
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    // A second copy on another filesystem disk (config/filesystems.php), such as
    // an S3 bucket or SFTP server elsewhere. Empty: this server only.
    'disk' => env('BACKUP_DISK'),

    // Folders with uploaded files, included as files/<name>/…; the relative paths
    // in `exclude` are skipped (upload scratch space, exports that expire anyway).
    'files' => [
        'private' => storage_path('app/private'),
        'public' => storage_path('app/public'),
    ],
    'exclude' => ['livewire-tmp', 'exports'],

    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),
];
