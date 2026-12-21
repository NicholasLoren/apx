<?php

namespace App\Livewire\Dashboard;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Enums\Scope;
use App\Models\Order;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dashboard → Orders (FR-73, the brief's "My orders"). Traders see orders they
 * buy or sell in; staff with the all grant see every order, and those who
 * settle disputes get the disputed and reported views.
 */
class Orders extends Component
{
    use WithPagination;

    #[Url(except: 'open')]
    public string $show = 'open';

    #[Url(except: '')]
    public string $side = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->grant('orders.browse') !== null, 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['show', 'side', 'search'], true)) {
            $this->resetPage();
        }
    }

    /** @return array<string, string> */
    private function tabs(): array
    {
        $tabs = ['open' => __('Open'), 'completed' => __('Completed'), 'cancelled' => __('Cancelled'), 'all' => __('All')];
        if (auth()->user()->can(Permission::OrdersResolve->value)) {
            $tabs = ['disputed' => __('Disputed'), 'reported' => __('Reported messages')] + $tabs;
        }

        return $tabs;
    }

    public function render()
    {
        $user = auth()->user();
        $own = $user->grant('orders.browse') === Scope::Own;
        $show = array_key_exists($this->show, $this->tabs()) ? $this->show : 'open';
        $open = collect(OrderStatus::cases())->filter->open()->map->value->all();

        $base = Order::query()
            ->when($own, fn ($q) => $q->involving($user))
            ->when($this->side === 'buying', fn ($q) => $q->where('buyer_id', $user->id))
            ->when($this->side === 'selling', fn ($q) => $q->where('seller_id', $user->id))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('reference', 'like', '%'.$this->search.'%')->orWhere('title', 'like', '%'.$this->search.'%')));

        $rows = (clone $base)
            ->when($show === 'open', fn ($q) => $q->whereIn('status', $open))
            ->when(in_array($show, ['completed', 'cancelled', 'disputed'], true), fn ($q) => $q->where('status', $show))
            ->when($show === 'reported', fn ($q) => $q->whereHas('messages', fn ($q) => $q->whereNotNull('reported_at')))
            ->with('buyer:id,name', 'seller:id,name')
            ->latest('updated_at')->paginate(20);

        return view('livewire.dashboard.orders', [
            'rows' => $rows,
            'tabs' => $this->tabs(),
            'show' => $show,
            'own' => $own,
            'counts' => ['open' => (clone $base)->whereIn('status', $open)->count(), 'disputed' => (clone $base)->where('status', 'disputed')->count()],
            'unread' => $rows->getCollection()->mapWithKeys(fn (Order $o) => [$o->id => $o->unreadFor($user)]),
        ]);
    }
}
