<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Reconciliation as Resolved;
use App\Models\ServiceOrder;
use App\Support\Finance\Reconciliation as Finance;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Dashboard → Reconciliation (FR-84): differences until resolved, and what was resolved. */
class Reconciliation extends Component
{
    #[Url(except: 'open')]
    public string $show = 'open';

    #[Url(except: '')]
    public string $issue = '';

    /** "type#id#issue" of the row being resolved. */
    public string $resolving = '';

    public string $note = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::FinanceView->value), 403);
    }

    public function open(string $key): void
    {
        $this->resolving = $key;
        $this->reset('note');
        $this->resetErrorBag();
    }

    public function resolve(Finance $finance): void
    {
        $this->resetErrorBag();
        [$type, $id, $issue] = array_pad(explode('#', $this->resolving, 3), 3, '');
        $class = Relation::getMorphedModel($type) ?? $type;
        abort_unless(in_array($class, [Payment::class, Order::class, Invoice::class, ServiceOrder::class, OnlinePayment::class, Payout::class], true), 404);
        $finance->resolve(auth()->user(), $issue, $class::findOrFail((int) $id), $this->note);
        $this->reset('resolving', 'note');
        $this->dispatch('toast', message: __('Resolved. It moves to the resolved list.'));
    }

    public function render(Finance $finance)
    {
        return view('livewire.dashboard.reconciliation', [
            'rows' => $this->show === 'open' ? $finance->differences()->when($this->issue !== '', fn ($c) => $c->where('issue', $this->issue)) : collect(),
            'resolved' => $this->show === 'resolved' ? Resolved::with('resolver:id,name')->latest()->limit(200)->get() : collect(),
        ]);
    }
}
