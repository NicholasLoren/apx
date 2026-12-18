<?php

namespace App\Console\Commands;

use App\Support\Exchange\Orders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('apx:orders:complete-inspected')]
#[Description('Complete exchange orders whose inspection window ended without a dispute (FR-75)')]
class CompleteInspectedOrders extends Command
{
    public function handle(Orders $orders): int
    {
        $this->components->twoColumnDetail('Orders completed', (string) $orders->completeInspected());

        return self::SUCCESS;
    }
}
