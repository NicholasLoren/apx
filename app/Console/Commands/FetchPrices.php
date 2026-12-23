<?php

namespace App\Console\Commands;

use App\Support\Prices\PriceFeeds;
use Illuminate\Console\Command;

/** Fetch automatic prices from the sources that are due (FR-34). --force asks every source now. */
class FetchPrices extends Command
{
    protected $signature = 'apx:prices:fetch {--force : Ask every source now, however recently it was asked}';

    protected $description = 'Fetch mineral prices from the automatic price feeds';

    public function handle(PriceFeeds $feeds): int
    {
        $result = $feeds->run((bool) $this->option('force'));
        $this->components->info('Prices written: '.$result['prices']);
        foreach ($result['errors'] as $source => $error) {
            $this->components->warn("$source: $error");
        }

        return self::SUCCESS;
    }
}
