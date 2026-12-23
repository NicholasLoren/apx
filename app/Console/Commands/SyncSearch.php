<?php

namespace App\Console\Commands;

use App\Support\Search\Meilisearch;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** T-22: rebuilds the Meilisearch index when something changed, or every few hours anyway. */
class SyncSearch extends Command
{
    protected $signature = 'apx:search:sync {--force : Rebuild now}';

    protected $description = 'Rebuild the Meilisearch index from the database';

    public function handle(Meilisearch $search): int
    {
        if (! Meilisearch::on()) {
            $this->line('Meilisearch is not turned on in Settings → Search.');

            return self::SUCCESS;
        }
        $synced = Cache::get('search:synced_at');
        $due = ! $synced || Carbon::parse($synced)->lte(now()->subHours((int) setting('search.rebuild_hours')));
        if (! $this->option('force') && ! $due && ! Cache::get('search:dirty')) {
            return self::SUCCESS;
        }
        $this->info('Sent '.$search->sync().' documents.');

        return self::SUCCESS;
    }
}
