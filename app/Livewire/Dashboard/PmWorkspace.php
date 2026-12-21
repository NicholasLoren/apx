<?php

namespace App\Livewire\Dashboard;

use App\Models\ServiceOrder;
use App\Models\ServiceOrderMilestone;
use App\Support\Auditor;
use App\Support\Work\ServiceOrders;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * FR-91: the workspace on an active project-management order. The team and
 * whoever delivers keep milestones and a weekly note; the client reads them.
 * Files are the order's own (timeline). This is not Jira.
 */
class PmWorkspace extends Component
{
    #[Locked]
    public int $orderId;

    public string $milestone = '';

    public string $dueOn = '';

    public string $note = '';

    public function mount(int $orderId, ServiceOrders $orders): void
    {
        $order = ServiceOrder::findOrFail($orderId);
        abort_unless($orders->canSee(auth()->user(), $order) && $order->hasWorkspace(), 403);
        $this->orderId = $order->id;
        $this->note = (string) $order->notes()->whereDate('week_of', $this->monday())->value('body');
    }

    public function addMilestone(): void
    {
        $order = $this->writable();
        $data = $this->validate(['milestone' => ['required', 'string', 'min:3', 'max:160'], 'dueOn' => ['nullable', 'date_format:Y-m-d']], [], ['milestone' => 'milestone', 'dueOn' => __('due date')]);
        $order->milestones()->create(['title' => trim($data['milestone']), 'due_on' => $data['dueOn'] ?: null, 'sort' => (int) $order->milestones()->max('sort') + 1]);
        $this->reset('milestone', 'dueOn');
    }

    public function toggle(int $id): void
    {
        $order = $this->writable();
        $m = ServiceOrderMilestone::where('service_order_id', $order->id)->findOrFail($id);
        $m->update(['done_at' => $m->done_at ? null : now()]);
        app(Auditor::class)->record($m->done_at ? 'service_order.milestone_done' : 'service_order.milestone_reopened', $order, ['milestone' => $m->title]);
    }

    public function removeMilestone(int $id): void
    {
        $order = $this->writable();
        ServiceOrderMilestone::where('service_order_id', $order->id)->findOrFail($id)->delete();
    }

    public function saveNote(): void
    {
        $order = $this->writable();
        $this->validate(['note' => ['required', 'string', 'min:10', 'max:5000']], [], ['note' => __('weekly note')]);
        $order->notes()->updateOrCreate(['week_of' => $this->monday()], ['body' => trim($this->note), 'user_id' => auth()->id()]);
        $this->dispatch('toast', message: __('Weekly note saved. The client can read it.'));
    }

    public function render(ServiceOrders $orders)
    {
        $order = ServiceOrder::with('milestones', 'notes.author:id,name', 'events.media')->findOrFail($this->orderId);

        return view('livewire.dashboard.pm-workspace', [
            'order' => $order,
            'write' => $this->mayWrite($orders, $order),
            'files' => $order->events->flatMap(fn ($e) => $e->getMedia('files'))->sortByDesc('id')->values(),
            'week' => $this->monday(),
        ]);
    }

    private function monday(): Carbon
    {
        return now(setting('formats.timezone'))->startOfWeek()->startOfDay();
    }

    private function mayWrite(ServiceOrders $orders, ServiceOrder $order): bool
    {
        $user = auth()->user();

        return $order->status->open() && ($orders->isTeam($user) || ($order->assignee_id === $user->id && $user->grant('service-orders.update') !== null));
    }

    private function writable(): ServiceOrder
    {
        $this->resetErrorBag();
        $order = ServiceOrder::findOrFail($this->orderId);
        abort_unless($order->hasWorkspace() && $this->mayWrite(app(ServiceOrders::class), $order), 403);

        return $order;
    }
}
