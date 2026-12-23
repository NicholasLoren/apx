<?php

namespace App\Livewire\Dashboard;

use App\Enums\ServiceOrderStatus as S;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\ServiceOrder;
use App\Support\Finance\Payouts;
use Livewire\Component;

/**
 * Dashboard → My money (FR-84): what a person paid and was paid on exchange
 * orders, what they earned delivering service orders, and their invoices.
 * Also the payouts APXTRACT owes or sent them, and the bank account payouts go
 * to (FR-85), which only they and people who send payouts can see.
 */
class Money extends Component
{
    /** @var array{bank: string, branch: string, account_name: string, account_number: string, swift: string} */
    public array $bank = ['bank' => '', 'branch' => '', 'account_name' => '', 'account_number' => '', 'swift' => ''];

    public bool $editingBank = false;

    public function mount(): void
    {
        $this->bank = array_merge($this->bank, Payouts::bankDetails(auth()->user()) ?? []);
    }

    public function saveBank(Payouts $payouts): void
    {
        $payouts->saveBankDetails(auth()->user(), $this->bank);
        $this->editingBank = false;
        $this->dispatch('toast', message: __('Bank details saved. Payouts go to this account.'));
    }

    public function render()
    {
        $me = auth()->user();
        $orderType = (new Order)->getMorphClass();

        return view('livewire.dashboard.money', [
            'paid' => Payment::where('payable_type', $orderType)->where('user_id', $me->id)->with('payable:id,reference,title')->latest('id')->limit(100)->get(),
            'received' => Payment::where('payable_type', $orderType)->whereIn('payable_id', Order::where('seller_id', $me->id)->select('id'))->with('payable:id,reference,title', 'user:id,name')->latest('id')->limit(100)->get(),
            'earned' => ServiceOrder::where('assignee_id', $me->id)->whereIn('status', [S::Approved->value, S::Closed->value])->whereNotNull('price_minor')->latest('approved_at')->limit(100)->get(),
            'invoices' => Invoice::where('client_id', $me->id)->latest('id')->limit(100)->get(),
            'payouts' => Payout::where('user_id', $me->id)->with('payable')->latest('id')->limit(100)->get(),
            'hasBank' => Payouts::bankDetails($me) !== null,
            'payoutsOn' => (bool) setting('payments.exchange_enabled') || Payout::where('user_id', $me->id)->exists() || $me->profiles()->exists(),
        ]);
    }
}
