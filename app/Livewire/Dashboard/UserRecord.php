<?php

namespace App\Livewire\Dashboard;

use App\Enums\Scope;
use App\Livewire\Concerns\EditsUserRoles;
use App\Livewire\Concerns\ShowsRecord;
use App\Models\Consultation;
use App\Models\Listing;
use App\Models\User;
use App\Support\UserAdmin;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A person's page (T-12): details, roles, activity, their listings and consultations. */
class UserRecord extends Component
{
    use EditsUserRoles;
    use ShowsRecord;

    #[Locked]
    public int $userId;

    public function mount(User $user): void
    {
        abort_unless(auth()->user()->mayOn('users.view', $user, 'id'), 403);
        $this->userId = $user->id;
    }

    private function person(): User
    {
        $user = User::with('roles', 'socialAccounts')->findOrFail($this->userId);
        abort_unless(auth()->user()->mayOn('users.view', $user, 'id'), 403);

        return $user;
    }

    public function suspend(bool $suspend, UserAdmin $admin): void
    {
        $user = $this->person();
        $admin->suspend(auth()->user(), $user, $suspend);
        $this->toast($suspend ? __(':name is suspended and signed out everywhere.', ['name' => $user->name]) : __(':name can sign in again.', ['name' => $user->name]));
    }

    public function trash(UserAdmin $admin)
    {
        $user = $this->person();
        $admin->trash(auth()->user(), $user);
        session()->flash('toast', "{$user->name} moved to the trash and signed out. Restore from Trash within 30 days.");

        return $this->redirectRoute('dashboard.users', navigate: true);
    }

    public function render()
    {
        $me = auth()->user();
        $user = $this->person();
        $tabs = ['overview' => __('Overview')]
            + ($me->can('audit.browse') ? ['activity' => __('Activity')] : [])
            + ($me->grant('listings.browse') === Scope::All ? ['listings' => __('Listings')] : [])
            + ($me->grant('consultations.browse') === Scope::All ? ['consultations' => __('Consultations')] : []);
        $tab = $this->pickTab($tabs);
        $near = $this->neighbours($me->can('users.browse') ? User::query()->latest()->orderByDesc('id') : null, $user->id);

        return view('livewire.dashboard.user-record', [
            'user' => $user,
            'tabs' => $tabs,
            'near' => $near,
            'manage' => UserAdmin::mayManage($me, $user),
            'status' => $user->isSuspended() ? 'suspended' : ($user->hasVerifiedEmail() ? 'active' : 'unverified'),
            'activity' => $tab === 'activity' ? $this->activity($user, byThem: true) : collect(),
            'listings' => $tab === 'listings' ? Listing::where('owner_id', $user->id)->latest('updated_at')->limit(50)->get() : collect(),
            'consultations' => $tab === 'consultations' ? Consultation::where('user_id', $user->id)->latest()->limit(50)->get() : collect(),
            'editingUser' => $this->editing ? User::find($this->editing) : null,
            'assignable' => UserAdmin::assignable($me),
            'can' => ['update' => $me->can('users.update'), 'suspend' => $me->can('users.suspend'), 'delete' => $me->can('users.delete')],
        ]);
    }
}
