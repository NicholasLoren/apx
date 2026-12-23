<?php

namespace App\Console\Commands;

use App\Support\News\NewsFeeds;
use Illuminate\Console\Command;

/** FR-123: adds new articles from the news sources to the review queue. */
class FetchNews extends Command
{
    protected $signature = 'apx:news:fetch {--force : Ask every active source now, even if it is not due}';

    protected $description = 'Add new articles from the news sources to the review queue';

    public function handle(NewsFeeds $feeds): int
    {
        foreach ($feeds->run((bool) $this->option('force')) as $id => $result) {
            $this->line(is_int($result) ? "Source $id: $result new" : "Source $id failed: $result");
        }

        return self::SUCCESS;
    }
}
