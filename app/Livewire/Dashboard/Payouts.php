<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Payout;
use App\Support\Finance\Payouts as Money;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dashboard → Payouts (FR-84, FR-85). finance.view sees them; payouts.send records a
 * payout sent (with the bank's reference) or cancels it, and sees the payee's bank details.
 */
class Payouts extends Component
{
    use WithPagination;

    #[Url(except: 'pending')]
    public string $status = 'pending';

    #[Locked]
    public ?int $openId = null;

    public string $action = '';

    public string $method = 'bank-transfer';

    public string $sentReference = '';

    public string $cancelReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::FinanceView->value), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
        $this->reset('openId', 'action');
    }

    public function open(int $id, string $action): void
    {
        $this->authorize(Permission::PayoutsSend->value);
        $this->openId = Payout::where('status', 'pending')->findOrFail($id)->id;
        $this->action = $action === 'cancel' ? 'cancel' : 'send';
        $this->reset('sentReference', 'cancelReason');
        $this->resetErrorBag();
    }

    public function send(Money $money): void
    {
        $money->send(auth()->user(), Payout::findOrFail($this->openId), $this->method, $this->sentReference);
        $this->reset('openId', 'action', 'sentReference');
        $this->dispatch('toast', message: __('Payout recorded as sent. The payee is told.'));
    }

    public function cancel(Money $money): void
    {
        $money->cancel(auth()->user(), Payout::findOrFail($this->openId), $this->cancelReason);
        $this->reset('openId', 'action', 'cancelReason');
        $this->dispatch('toast', message: __('Payout cancelled.'));
    }

    public function render()
    {
        $send = auth()->user()->can(Permission::PayoutsSend->value);

        return view('livewire.dashboard.payouts', [
            'payouts' => Payout::with('user:id,name,email,payout_details', 'payable', 'sender:id,name')
                ->when(in_array($this->status, array_keys(Payout::STATUSES), true), fn ($q) => $q->where('status', $this->status))
                ->orderByRaw("status = 'pending' desc")->orderBy('due_at')->latest('id')->paginate(25),
            'totals' => Payout::where('status', 'pending')->selectRaw('currency, sum(amount_minor) as total, count(*) as n')->groupBy('currency')->get(),
            'canSend' => $send,
            'bank' => fn (Payout $p) => $send ? Money::bankDetails($p->user) : null,
        ]);
    }
}
