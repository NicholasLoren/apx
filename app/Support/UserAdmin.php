<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\RoleRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff actions on accounts (T-12). Every method re-checks permissions.
 * Nobody acts on their own account here, only super admins act on super
 * admins, and admin-level roles need `users.inviteAdmin` (D-07, D-08).
 */
class UserAdmin
{
    public function __construct(private Auditor $auditor) {}

    public static function mayManage(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }
        if ($target->isSuperAdmin()) {
            return $actor->isSuperAdmin();
        }
        if ($target->hasAnyRole([Role::Admin->value])) {
            return $actor->can(Permission::UsersInviteAdmin->value);
        }

        return true;
    }

    /** Roles this person may add or remove. */
    public static function assignable(User $actor): array
    {
        return array_values(array_filter(Role::cases(),
            fn (Role $r) => ! $r->isAdminLevel() || $actor->can(Permission::UsersInviteAdmin->value)));
    }

    /** @param list<string> $roles */
    public function setRoles(User $actor, User $target, array $roles): void
    {
        $this->guard($actor, $target, 'users.update');

        $wanted = collect($roles)->map(fn ($r) => Role::from($r));
        $allowed = collect(static::assignable($actor));
        $current = collect($target->getRoleNames())->map(fn ($r) => Role::tryFrom($r))->filter();

        // Roles the actor may not touch stay as they are.
        $final = $current->reject(fn (Role $r) => $allowed->contains($r))
            ->merge($wanted->filter(fn (Role $r) => $allowed->contains($r)))
            ->unique()->values();

        if ($final->isEmpty()) {
            throw ValidationException::withMessages(['roles' => __('Keep at least one role. Every account is at least a Client.')]);
        }
        if ($current->contains(Role::SuperAdmin) && ! $final->contains(Role::SuperAdmin)
            && User::role(Role::SuperAdmin->value)->count() <= 1) {
            throw ValidationException::withMessages(['roles' => __('This is the last super admin. Add another before removing this one.')]);
        }

        $before = $current->map->value->sort()->values()->all();
        $target->syncRoles($final->map->value->all());
        $after = $final->map->value->sort()->values()->all();

        if ($before !== $after) {
            $this->auditor->record('user.roles_changed', $target, ['from' => $before, 'to' => $after], $actor);
        }
    }

    public function suspend(User $actor, User $target, bool $suspend): void
    {
        $this->guard($actor, $target, Permission::UsersSuspend->value);

        $target->forceFill(['suspended_at' => $suspend ? now() : null])->save();
        if ($suspend) {
            DB::table('sessions')->where('user_id', $target->id)->delete();
        }
        $this->auditor->record($suspend ? 'user.suspended' : 'user.reactivated', $target, ['email' => $target->email], $actor);
    }

    /** Move to the trash (D-10). Restorable for 30 days, then erased. */
    public function trash(User $actor, User $target): void
    {
        $this->guard($actor, $target, 'users.delete');

        DB::table('sessions')->where('user_id', $target->id)->delete();
        $target->delete();
        $this->auditor->record('user.trashed', $target, ['email' => $target->email], $actor);
    }

    public function decide(User $actor, RoleRequest $request, bool $approve, ?string $reason = null): void
    {
        if (! $actor->can(Permission::RoleRequestsDecide->value) || $actor->id === $request->user_id) {
            throw new AuthorizationException;
        }
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['reason' => __('This request was already decided.')]);
        }
        if (! $approve && blank($reason)) {
            throw ValidationException::withMessages(['reason' => __('Say why, so the person knows what to change.')]);
        }

        DB::transaction(function () use ($actor, $request, $approve, $reason) {
            $request->forceFill([
                'status' => $approve ? 'approved' : 'rejected',
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'reason' => $reason,
            ])->save();

            if ($approve) {
                $request->user->assignRole($request->role->value);
            }
            $this->auditor->record($approve ? 'role_request.approved' : 'role_request.rejected', $request->user, ['role' => $request->role->value, 'reason' => $reason], $actor);
        });
    }

    private function guard(User $actor, User $target, string $permission): void
    {
        if (! $actor->can($permission) || ! static::mayManage($actor, $target)) {
            throw new AuthorizationException;
        }
    }
}
