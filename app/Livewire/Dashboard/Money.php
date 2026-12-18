<?php

namespace App\Livewire\Dashboard;

use App\Enums\ServiceOrderStatus as S;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ServiceOrder;
use Livewire\Component;

/**
 * Dashboard → My money (FR-84): what a person paid and was paid on exchange
 * orders, what they earned delivering service orders, and their invoices.
 * Payouts through APXTRACT start with a payment partner (FR-80).
 */
class Money extends Component
{
    public function render()
    {
        $me = auth()->user();
        $orderType = (new Order)->getMorphClass();

        return view('livewire.dashboard.money', [
            'paid' => Payment::where('payable_type', $orderType)->where('user_id', $me->id)->with('payable:id,reference,title')->latest('id')->limit(100)->get(),
            'received' => Payment::where('payable_type', $orderType)->whereIn('payable_id', Order::where('seller_id', $me->id)->select('id'))->with('payable:id,reference,title', 'user:id,name')->latest('id')->limit(100)->get(),
            'earned' => ServiceOrder::where('assignee_id', $me->id)->whereIn('status', [S::Approved->value, S::Closed->value])->whereNotNull('price_minor')->latest('approved_at')->limit(100)->get(),
            'invoices' => Invoice::where('client_id', $me->id)->latest('id')->limit(100)->get(),
        ]);
    }
}
