<?php

namespace App\Support\Finance;

use App\Enums\ServiceOrderStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ServiceOrder;

/**
 * Where order events meet money (FR-83, FR-84, FR-85): payment confirmed, order
 * complete, order refunded or cancelled. Commission is charged when due, held money
 * is released as a payout, and both are undone when an order is refunded.
 */
class Settlement
{
    public function __construct(private Commission $commission, private Payouts $payouts) {}

    public function paid(Order|ServiceOrder $order): void
    {
        $this->commission->due($order, 'paid');
        // A provider's order approved before the client paid its invoice: release now.
        if ($order instanceof ServiceOrder && in_array($order->status, [ServiceOrderStatus::Approved, ServiceOrderStatus::Closed], true)) {
            $this->completed($order);
        }
    }

    public function completed(Order|ServiceOrder $order): void
    {
        $this->commission->due($order, 'completed');
        $this->payouts->release($order);
    }

    /** @param string $why "refunded" or "cancelled" */
    public function undone(Order|ServiceOrder $order, string $why): void
    {
        $this->commission->reverse($order, $why);
        $this->payouts->cancelFor($order, __('The order was :why.', ['why' => __($why)]));
    }

    /** A client paid an invoice: if it is a provider's service order, its money is now held. */
    public function invoicePaid(Invoice $invoice): void
    {
        if ($invoice->kind === 'service' && $invoice->order) {
            $this->paid($invoice->order);
        }
    }
}
