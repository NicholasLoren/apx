<?php

namespace App\Livewire\Dashboard;

use App\Enums\Role;
use App\Models\Invitation;
use App\Support\Invitations as InvitationService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Invitations (T-14, D-08): send, resend and revoke. Needs `invitations.browse`; sending needs `users.invite`. */
class Invitations extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'pending';

    #[Url(as: 'q')]
    public string $search = '';

    public string $email = '';

    public string $name = '';

    public string $role = '';

    /** Confirmation of the last action, shown above the list. */
    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('invitations.browse'), 403);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function send(InvitationService $invitations): void
    {
        $roles = array_map(fn (Role $r) => $r->value, InvitationService::rolesFor(auth()->user()));
        abort_if($roles === [], 403);

        $data = $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in($roles)],
        ], ['role.in' => 'Choose a role you are allowed to give.']);

        $invitations->send(auth()->user(), $data['email'], $data['name'], Role::from($data['role']));

        $this->reset('email', 'name', 'role');
        $this->status = 'pending';
        $this->notice = "Invitation sent to {$data['email']}. The link expires in 7 days.";
    }

    public function resend(int $id, InvitationService $invitations): void
    {
        $invitation = Invitation::findOrFail($id);
        $invitations->resend(auth()->user(), $invitation);
        $this->notice = "Invitation sent again to {$invitation->email}. The new link expires in 7 days; the old one no longer works.";
    }

    public function revoke(int $id, InvitationService $invitations): void
    {
        $invitation = Invitation::findOrFail($id);
        $invitations->revoke(auth()->user(), $invitation);
        $this->notice = "Invitation to {$invitation->email} revoked. Its link no longer works.";
    }

    public function render()
    {
        $user = auth()->user();
        $base = Invitation::query()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('email', 'like', '%'.trim($this->search).'%')
                ->orWhere('name', 'like', '%'.trim($this->search).'%')));

        $counts = [
            'pending' => (clone $base)->pending()->count(),
            'all' => (clone $base)->count(),
        ];

        $rows = $base->with('inviter:id,name')
            ->when($this->status === 'pending', fn ($q) => $q->pending())
            ->latest('sent_at')->paginate(20);

        return view('livewire.dashboard.invitations', [
            'rows' => $rows,
            'counts' => $counts,
            'roles' => InvitationService::rolesFor($user),
            'canRevoke' => $user->can('invitations.delete'),
        ]);
    }
}
