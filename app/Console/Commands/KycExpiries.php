<?php

namespace App\Console\Commands;

use App\Support\Identity\Kyc;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('apx:kyc:expiries')]
#[Description('Remind people before their identity document expires, and mark expired checks (FR-112)')]
class KycExpiries extends Command
{
    public function handle(Kyc $kyc): int
    {
        $counts = $kyc->expiries();
        $this->info("Reminded {$counts['reminded']}, expired {$counts['expired']}.");

        return self::SUCCESS;
    }
}
