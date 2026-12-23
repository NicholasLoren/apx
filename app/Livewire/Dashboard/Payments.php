<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\OnlinePayment;
use App\Models\Payment;
use App\Support\Payments\OnlinePayments;
use App\Support\Payments\PesapalException;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dashboard → Payments (FR-80, FR-85, finance.view): every payment in one place.
 * Online: each Pesapal attempt on invoices and exchange orders, with its status,
 * method, confirmation code and any problem; a waiting one can be checked with
 * Pesapal now instead of at the next 10-minute check. Recorded: bank or card
 * payments buyers reported on exchange orders, and whether the seller confirmed them.
 */
class Payments extends Component
{
    use WithPagination;

    #[Url(except: 'online')]
    public string $source = 'online';

    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $q = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::FinanceView->value), 403);
    }

    public function updated(string $name): void
    {
        if ($name === 'source') {
            $this->status = 'all';
        }
        $this->resetPage();
    }

    /** Ask Pesapal now where a waiting payment stands. */
    public function check(int $id, OnlinePayments $payments): void
    {
        $this->authorize(Permission::FinanceView->value);
        $payment = OnlinePayment::whereNotNull('tracking_id')->findOrFail($id);
        if (! $this->allowCheck()) {
            return;
        }
        try {
            $payment = $payments->refresh($payment);
        } catch (PesapalException $e) {
            $this->dispatch('toast', message: __('Pesapal did not answer: :error', ['error' => $e->getMessage()]));

            return;
        }
        $this->dispatch('toast', message: __('Pesapal says: :status.', ['status' => __(OnlinePayment::STATUSES[$payment->status] ?? $payment->status)]));
    }

    /** Ask Pesapal about every payment still waiting from the last 3 days. */
    public function checkAll(OnlinePayments $payments): void
    {
        $this->authorize(Permission::FinanceView->value);
        if (! $this->allowCheck()) {
            return;
        }
        $changed = 0;
        $failed = 0;
        OnlinePayment::where('status', 'pending')->whereNotNull('tracking_id')->where('created_at', '>', now()->subDays(3))
            ->orderBy('id')->limit(50)->get()
            ->each(function (OnlinePayment $p) use ($payments, &$changed, &$failed) {
                try {
                    $changed += $payments->refresh($p)->status !== 'pending' ? 1 : 0;
                } catch (PesapalException $e) {
                    $failed++;
                    report($e);
                }
            });
        $this->dispatch('toast', message: $failed
            ? __('Checked with Pesapal: :n changed, :failed could not be checked.', ['n' => $changed, 'failed' => $failed])
            : __('Checked with Pesapal: :n changed.', ['n' => $changed]));
    }

    private function allowCheck(): bool
    {
        $key = 'payments-check:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->dispatch('toast', message: __('Too many checks. Try again in a minute.'));

            return false;
        }
        RateLimiter::hit($key, 60);

        return true;
    }

    public function render()
    {
        $q = trim($this->q);
        $online = $this->source !== 'recorded';
        $statuses = $online ? OnlinePayment::STATUSES : Payment::STATUSES;
        $status = array_key_exists($this->status, $statuses) ? $this->status : null;

        $rows = $online
            ? OnlinePayment::with('payable', 'user:id,name')
                ->when($status, fn ($w) => $w->where('status', $status))
                ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('reference', 'like', "%{$q}%")->orWhere('confirmation_code', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))))
                ->latest('id')->paginate(25)
            : Payment::with('payable', 'user:id,name')
                ->when($status, fn ($w) => $w->where('status', $status))
                ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('psp_ref', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))))
                ->latest('id')->paginate(25);

        return view('livewire.dashboard.payments', [
            'rows' => $rows,
            'online' => $online,
            'statuses' => $statuses,
            'waiting' => OnlinePayment::where('status', 'pending')->whereNotNull('tracking_id')->where('created_at', '>', now()->subDays(3))->count(),
            'month' => OnlinePayment::where('status', 'completed')->where('completed_at', '>=', now()->startOfMonth())
                ->selectRaw('currency, sum(amount_minor) as total, count(*) as n')->groupBy('currency')->get(),
        ]);
    }
}
