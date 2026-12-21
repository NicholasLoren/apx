<?php

namespace App\Livewire\Dashboard;

use App\Enums\Scope;
use App\Enums\ServiceOrderStatus;
use App\Models\ServiceOrder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dashboard → Service orders (FR-70). Clients see what they ordered, experts
 * what they deliver; the team sees every order and the unassigned queue.
 */
class ServiceOrders extends Component
{
    use WithPagination;

    #[Url(except: 'open')]
    public string $show = 'open';

    #[Url(except: '')]
    public string $type = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->grant('service-orders.browse') !== null, 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['show', 'type', 'search'], true)) {
            $this->resetPage();
        }
    }

    /** @return array<string, string> */
    private function tabs(bool $team): array
    {
        $tabs = ['open' => __('Open'), 'waiting' => __('Needs me'), 'closed' => __('Closed'), 'cancelled' => __('Cancelled'), 'all' => __('All')];

        return $team ? ['unassigned' => __('Unassigned')] + $tabs : $tabs;
    }

    public function render()
    {
        $user = auth()->user();
        $own = $user->grant('service-orders.browse') === Scope::Own;
        $team = $user->grant('service-orders.update') === Scope::All;
        $tabs = $this->tabs($team);
        $show = array_key_exists($this->show, $tabs) ? $this->show : 'open';
        $open = collect(ServiceOrderStatus::cases())->filter->open()->map->value->all();
        // What waits for this user: deliveries to review as client; orders to accept or work on as whoever delivers.
        $waiting = fn ($q) => $q->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('client_id', $user->id)->where('status', ServiceOrderStatus::Delivered->value))
            ->orWhere(fn ($q) => $q->where('assignee_id', $user->id)->whereIn('status', ['submitted', 'in_review', 'active', 'in_revision', 'approved'])));

        $base = ServiceOrder::query()
            ->when($own, fn ($q) => $q->involving($user))
            ->when(array_key_exists($this->type, ServiceOrder::TYPES), fn ($q) => $q->where('type', $this->type))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('reference', 'like', '%'.$this->search.'%')->orWhere('title', 'like', '%'.$this->search.'%')));

        $rows = (clone $base)
            ->when($show === 'open', fn ($q) => $q->whereIn('status', $open))
            ->when($show === 'waiting', $waiting)
            ->when($show === 'unassigned', fn ($q) => $q->whereNull('assignee_id')->whereIn('status', ['submitted', 'in_review']))
            ->when(in_array($show, ['closed', 'cancelled'], true), fn ($q) => $q->where('status', $show))
            ->with('client:id,name', 'assignee:id,name')
            ->latest('updated_at')->paginate(20);

        return view('livewire.dashboard.service-orders', [
            'rows' => $rows, 'tabs' => $tabs, 'show' => $show, 'own' => $own,
            'counts' => [
                'open' => (clone $base)->whereIn('status', $open)->count(),
                'waiting' => $waiting(clone $base)->count(),
                'unassigned' => $team ? (clone $base)->whereNull('assignee_id')->whereIn('status', ['submitted', 'in_review'])->count() : null,
            ],
        ]);
    }
}
