<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\RoleRequest;
use App\Support\UserAdmin;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** FR-111 approval queue. Needs `roleRequests.decide`; nobody decides their own request. */
class RoleRequests extends Component
{
    use WithPagination;

    #[Url(except: 'pending')]
    public string $status = 'pending';

    public ?int $rejecting = null;

    public string $reason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::RoleRequestsDecide->value), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(int $id, UserAdmin $admin): void
    {
        $request = RoleRequest::with('user')->findOrFail($id);
        $admin->decide(auth()->user(), $request, true);
        $this->notice = __(':name is now :role.', ['name' => $request->user->name, 'role' => $request->role->label()]);
    }

    public function startReject(int $id): void
    {
        $this->rejecting = $id;
        $this->reason = '';
        $this->resetValidation();
    }

    public function reject(UserAdmin $admin): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Say why, so the person knows what to change.')]);
        $request = RoleRequest::with('user')->findOrFail($this->rejecting);
        $admin->decide(auth()->user(), $request, false, $this->reason);
        $this->rejecting = null;
        $this->notice = __('Request from :name rejected. They can see your reason.', ['name' => $request->user->name]);
    }

    public function render()
    {
        $base = RoleRequest::query();

        return view('livewire.dashboard.role-requests', [
            'rows' => (clone $base)->with('user.media', 'decider')->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
                ->orderBy($this->status === 'pending' ? 'created_at' : 'updated_at', $this->status === 'pending' ? 'asc' : 'desc')->paginate(20),
            'counts' => ['pending' => (clone $base)->pending()->count(), 'all' => (clone $base)->count()],
        ]);
    }
}
