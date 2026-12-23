<?php

namespace App\Console\Commands;

use App\Support\Payments\OnlinePayments;
use Illuminate\Console\Command;

/** Ask Pesapal about payments still waiting, in case its notification was missed (FR-80). */
class CheckPayments extends Command
{
    protected $signature = 'apx:payments:check';

    protected $description = 'Check online payments still waiting with Pesapal';

    public function handle(OnlinePayments $payments): int
    {
        $this->components->info('Payments that changed: '.$payments->checkPending());

        return self::SUCCESS;
    }
}
