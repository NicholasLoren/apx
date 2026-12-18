<?php

namespace App\Console\Commands;

use App\Support\Exchange\Orders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('apx:orders:payment-reminders')]
#[Description('Remind buyers a day before an exchange order\'s pay-by date, and tell both sides when it passes (FR-86)')]
class SendPaymentReminders extends Command
{
    public function handle(Orders $orders): int
    {
        $counts = $orders->paymentReminders();
        $this->components->twoColumnDetail('Buyers reminded', (string) $counts['reminded']);
        $this->components->twoColumnDetail('Orders past the pay-by date', (string) $counts['overdue']);

        return self::SUCCESS;
    }
}
