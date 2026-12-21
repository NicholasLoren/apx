<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;
use App\Models\User;
use App\Support\UserAdmin;

/**
 * The "Change roles" dialog, shared by the users list and a user's page.
 * Every call re-authorizes against the user being edited (UserAdmin).
 */
trait EditsUserRoles
{
    /**
     * User whose roles are being edited. Not #[Locked]: the modal clears it on
     * close. saveRoles() re-authorizes against this user on every call.
     */
    public ?int $editing = null;

    /** @var list<string> */
    public array $roles = [];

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
        $this->dispatch('toast', message: __('Roles of :name saved.', ['name' => $user->name]));
    }
}
