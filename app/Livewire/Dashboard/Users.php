<?php

namespace App\Livewire\Dashboard;

use App\Enums\Role;
use App\Livewire\Concerns\WithDataTable;
use App\Models\User;
use App\Support\UserAdmin;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Users (T-12): search, filter, quick view, change roles, suspend, move to trash, export. */
class Users extends Component
{
    use WithDataTable;

    #[Url(except: '')]
    public string $role = '';

    #[Url(except: '')]
    public string $status = '';

    /** User open in the quick view. */
    #[Url(as: 'user', except: null)]
    public ?int $viewing = null;

    /**
     * User whose roles are being edited. Not #[Locked]: the modal clears it on
     * close. saveRoles() re-authorizes against this user on every call.
     */
    public ?int $editing = null;

    /** @var list<string> */
    public array $roles = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('users.browse'), 403);
    }

    protected function sortable(): array
    {
        return ['name', 'email', 'created_at', 'last_seen_at'];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['role', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function editRoles(int $id): void
    {
        $user = User::findOrFail($id);
        abort_unless(auth()->user()->can('users.update') && UserAdmin::mayManage(auth()->user(), $user), 403);
        $this->editing = $user->id;
        $this->roles = $user->getRoleNames()->all();
        $this->resetValidation();
    }

    public function cancelRoles(): void
    {
        $this->editing = null;
    }

    public function saveRoles(UserAdmin $admin): void
    {
        $user = User::findOrFail($this->editing);
        $this->validate(['roles' => ['array'], 'roles.*' => ['string', 'in:'.implode(',', array_column(Role::cases(), 'value'))]]);
        $admin->setRoles(auth()->user(), $user, $this->roles);
        $this->editing = null;
        $this->notice = "Roles of {$user->name} updated.";
    }

    public function suspend(int $id, bool $suspend, UserAdmin $admin): void
    {
        $user = User::findOrFail($id);
        $admin->suspend(auth()->user(), $user, $suspend);
        $this->notice = $suspend ? "{$user->name} is suspended and signed out everywhere." : "{$user->name} can sign in again.";
    }

    public function trash(int $id, UserAdmin $admin): void
    {
        $user = User::findOrFail($id);
        $admin->trash(auth()->user(), $user);
        $this->viewing = null;
        $this->notice = "{$user->name} moved to the trash. Restore within 30 days from Trash.";
    }

    public function export()
    {
        abort_unless(auth()->user()->can('users.export'), 403);

        return $this->csv($this->query(), 'users', [
            'ID' => fn ($u) => $u->id,
            'Name' => fn ($u) => $u->name,
            'Email' => fn ($u) => $u->email,
            'Roles' => fn ($u) => $u->getRoleNames()->implode(', '),
            'Status' => fn ($u) => $this->statusOf($u),
            'Joined' => fn ($u) => $u->created_at?->toDateString(),
            'Last seen' => fn ($u) => $u->last_seen_at?->toDateTimeString(),
        ]);
    }

    public function statusOf(User $u): string
    {
        return $u->isSuspended() ? 'suspended' : ($u->hasVerifiedEmail() ? 'active' : 'unverified');
    }

    private function query(): Builder
    {
        $term = $this->term();

        return User::query()->with('roles')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when(Role::tryFrom($this->role), fn ($q, Role $r) => $q->role($r->value))
            ->when($this->status === 'suspended', fn ($q) => $q->whereNotNull('suspended_at'))
            ->when($this->status === 'active', fn ($q) => $q->whereNull('suspended_at')->whereNotNull('email_verified_at'))
            ->when($this->status === 'unverified', fn ($q) => $q->whereNull('suspended_at')->whereNull('email_verified_at'));
    }

    public function render()
    {
        $actor = auth()->user();
        $viewed = $this->viewing ? User::with('roles', 'socialAccounts')->find($this->viewing) : null;

        return view('livewire.dashboard.users', [
            'rows' => $this->applySort($this->query(), 'created_at')->paginate($this->perPage),
            'viewed' => $viewed,
            'editingUser' => $this->editing ? User::find($this->editing) : null,
            'assignable' => UserAdmin::assignable($actor),
            'can' => [
                'update' => $actor->can('users.update'),
                'suspend' => $actor->can('users.suspend'),
                'delete' => $actor->can('users.delete'),
                'export' => $actor->can('users.export'),
            ],
        ]);
    }
}
