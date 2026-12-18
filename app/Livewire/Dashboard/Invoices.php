<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Invoice;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Dashboard → Invoices (FR-81). Finance sees every invoice; a client sees their own. */
class Invoices extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $me = auth()->user();
        $all = $me->can(Permission::FinanceView->value) || $me->can(Permission::InvoicesIssue->value);

        return view('livewire.dashboard.invoices', [
            'all' => $all,
            'rows' => Invoice::query()->when(! $all, fn ($q) => $q->where('client_id', $me->id))
                ->when(array_key_exists($this->status, Invoice::STATUSES), fn ($q) => $q->where('status', $this->status))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', '%'.$this->search.'%')->orWhere('client_name', 'like', '%'.$this->search.'%')))
                ->with('order:id,reference')->latest('id')->paginate(50),
        ]);
    }
}
