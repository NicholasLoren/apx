<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationSent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** Sending, resending, revoking and accepting invitations (D-08, T-14). */
class Invitations
{
    public function __construct(private Auditor $auditor) {}

    /** Roles this person may invite someone to. */
    public static function rolesFor(User $inviter): array
    {
        if (! $inviter->can(Permission::UsersInvite->value)) {
            return [];
        }

        return array_values(array_filter(Role::cases(),
            fn (Role $r) => ! $r->isAdminLevel() || $inviter->can(Permission::UsersInviteAdmin->value)));
    }

    public function send(User $inviter, string $email, ?string $name, Role $role): Invitation
    {
        $this->authorizeRole($inviter, $role);
        $email = mb_strtolower(trim($email));

        if (Invitation::pending()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('This person already has a pending invitation. Resend it from the list instead.')]);
        }
        if (User::where('email', $email)->first()?->hasRole($role->value)) {
            throw ValidationException::withMessages(['email' => __('This person already has an account with the :role role.', ['role' => $role->label()])]);
        }

        $invitation = new Invitation(['email' => $email, 'name' => $name ?: null, 'role' => $role, 'invited_by' => $inviter->id]);
        $token = $invitation->issueToken();
        $invitation->save();

        $this->mail($invitation, $token);
        $this->auditor->record('invitation.sent', $invitation, ['email' => $email, 'role' => $role->value], $inviter);

        return $invitation;
    }

    public function resend(User $inviter, Invitation $invitation): void
    {
        $this->authorizeRole($inviter, $invitation->role);
        if ($invitation->accepted_at || $invitation->revoked_at) {
            throw ValidationException::withMessages(['invitation' => __('Only pending or expired invitations can be resent.')]);
        }

        $token = $invitation->issueToken();
        $invitation->save();

        $this->mail($invitation, $token);
        $this->auditor->record('invitation.resent', $invitation, ['email' => $invitation->email], $inviter);
    }

    public function revoke(User $actor, Invitation $invitation): void
    {
        if (! $actor->can('invitations.delete')) {
            throw new AuthorizationException;
        }
        if ($invitation->accepted_at || $invitation->revoked_at) {
            return;
        }

        $invitation->forceFill(['revoked_at' => now()])->save();
        $this->auditor->record('invitation.revoked', $invitation, ['email' => $invitation->email], $actor);
    }

    /**
     * Accept for an existing account (signed in as the invited email) or create
     * one. Inviting proves the address, so a new account starts verified.
     */
    public function accept(Invitation $invitation, ?User $user, array $details = []): User
    {
        return DB::transaction(function () use ($invitation, $user, $details) {
            $invitation = Invitation::lockForUpdate()->findOrFail($invitation->id);
            if (! $invitation->isPending()) {
                throw ValidationException::withMessages(['invitation' => __('This invitation can no longer be used.')]);
            }

            if (! $user) {
                $user = User::create(['name' => $details['name'], 'email' => $invitation->email, 'password' => $details['password']]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $user->assignRole(Role::Client->value);
            }

            $user->assignRole($invitation->role->value);
            $invitation->forceFill(['accepted_at' => now(), 'accepted_by' => $user->id])->save();
            $this->auditor->record('invitation.accepted', $invitation, ['role' => $invitation->role->value], $user);

            return $user;
        });
    }

    private function authorizeRole(User $inviter, Role $role): void
    {
        if (! in_array($role, static::rolesFor($inviter), true)) {
            throw new AuthorizationException;
        }
    }

    private function mail(Invitation $invitation, string $token): void
    {
        Notification::route('mail', $invitation->email)
            ->notify(new InvitationSent($invitation, $token));
    }
}
