<?php

namespace App\Livewire\Dashboard;

use App\Enums\Role;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Invitation;
use App\Support\Invitations as InvitationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Invitations (T-14, D-08): send, resend and revoke. Needs `invitations.browse`; sending needs `users.invite`. */
class Invitations extends Component
{
    use WithDataTable;

    #[Url(except: 'all')]
    public string $status = 'all';

    /** @var list<string> role filter */
    #[Url(as: 'role', except: [])]
    public array $roleFilter = [];

    /** The invite dialog is open; ?invite=1 opens it from a link. */
    #[Url(as: 'invite', except: false)]
    public $inviting = false;

    public string $email = '';

    public string $name = '';

    public string $role = '';

    /** Invitation open in the quick view. */
    #[Url(as: 'inv', except: null)]
    public ?int $viewing = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('invitations.browse'), 403);
    }

    public function updatedInviting($value): void
    {
        $this->inviting = (bool) $value;
    }

    protected function sortable(): array
    {
        return ['sent_at', 'email'];
    }

    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['status', 'roleFilter'], true)) {
            $this->filtersChanged();
        }
    }

    public function clearFilters(): void
    {
        [$this->search, $this->roleFilter] = ['', []];
        $this->filtersChanged();
    }

    /** Revoke every selected invitation that is still pending. */
    public function revokeSelected(InvitationService $invitations): void
    {
        abort_unless(auth()->user()->can('invitations.delete'), 403);

        $done = 0;
        foreach (Invitation::whereKey($this->selectedIds())->pending()->get() as $invitation) {
            $invitations->revoke(auth()->user(), $invitation);
            $done++;
        }
        $this->selected = [];
        $this->toast(($done === 1 ? __('1 invitation') : __(':done invitations', ['done' => $done])).__(' revoked. Their links no longer work.'));
    }

    protected function matching(): Builder
    {
        return $this->filtered();
    }

    protected function exportPermission(): string
    {
        return 'invitations.export';
    }

    protected function exportName(): string
    {
        return 'invitations';
    }

    protected function exportQuery(): Builder
    {
        return $this->applySort($this->filtered()->with('inviter:id,name'), 'sent_at');
    }

    protected function exportColumns(): array
    {
        return [
            'email' => [__('Email'), fn ($i) => $i->email],
            'name' => [__('Name'), fn ($i) => $i->name],
            'role' => [__('Role'), fn ($i) => $i->role->label()],
            'status' => [__('Status'), fn ($i) => $i->status()],
            'inviter' => [__('Invited by'), fn ($i) => $i->inviter?->name],
            'sent' => [__('Sent (UTC)'), fn ($i) => $i->sent_at?->toDateTimeString()],
        ];
    }

    private function filtered(?string $except = null): Builder
    {
        $term = $this->term();
        $roles = $this->allowed($this->roleFilter, array_column(Role::cases(), 'value'));

        return Invitation::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
            ->when($except !== 'status' && $this->status === 'pending', fn ($q) => $q->pending())
            ->when($except !== 'roles' && $roles, fn ($q) => $q->whereIn('role', $roles));
    }

    public function send(InvitationService $invitations): void
    {
        $roles = array_map(fn (Role $r) => $r->value, InvitationService::rolesFor(auth()->user()));
        abort_if($roles === [], 403);

        $data = $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in($roles)],
        ], ['role.in' => __('Choose a role you are allowed to give.')]);

        $invitations->send(auth()->user(), $data['email'], $data['name'], Role::from($data['role']));

        $this->reset('email', 'name', 'role');
        $this->inviting = false;
        $this->status = 'pending';
        $this->toast(__('Invitation sent to :email. The link expires in 7 days.', ['email' => $data['email']]));
    }

    public function resend(int $id, InvitationService $invitations): void
    {
        $invitation = Invitation::findOrFail($id);
        $invitations->resend(auth()->user(), $invitation);
        $this->toast(__('Invitation sent again to :email. The old link no longer works.', ['email' => $invitation->email]));
    }

    public function revoke(int $id, InvitationService $invitations): void
    {
        $invitation = Invitation::findOrFail($id);
        $invitations->revoke(auth()->user(), $invitation);
        $this->toast(__('Invitation to :email revoked. Its link no longer works.', ['email' => $invitation->email]));
    }

    public function render()
    {
        $user = auth()->user();
        $byRole = $this->facet($this->filtered('roles'), 'role');

        return view('livewire.dashboard.invitations', [
            'viewed' => $this->viewing ? Invitation::with('inviter:id,name')->find($this->viewing) : null,
            'rows' => $this->applySort($this->filtered()->with('inviter:id,name'), 'sent_at')->paginate($this->perPage),
            'counts' => [
                'all' => $this->filtered('status')->count(),
                'pending' => $this->filtered('status')->pending()->count(),
            ],
            'roleFacet' => array_map(fn (Role $r) => [$r->value, $r->label(), $byRole[$r->value] ?? 0], Role::cases()),
            'roles' => InvitationService::rolesFor($user),
            'canRevoke' => $user->can('invitations.delete'),
            'canExport' => $user->can('invitations.export'),
        ]);
    }
}
