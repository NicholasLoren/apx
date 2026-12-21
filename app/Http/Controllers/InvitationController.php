<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Accepting an invitation (T-14, D-08). The link works once and expires after 7 days. */
class InvitationController
{
    use PasswordValidationRules;

    public function show(Request $request, string $token): View
    {
        $invitation = Invitation::findByToken($token);

        return view('auth.invitation', [
            'token' => $token,
            'invitation' => $invitation,
            'state' => $invitation?->status() ?? 'invalid',
            'existing' => $invitation ? User::where('email', $invitation->email)->exists() : false,
            'user' => $request->user(),
        ]);
    }

    public function accept(Request $request, string $token, Invitations $invitations): RedirectResponse
    {
        $invitation = Invitation::findByToken($token);
        abort_unless($invitation?->isPending(), 410);

        $user = $request->user();
        $existing = User::where('email', $invitation->email)->first();

        if ($existing) {
            // Accepting adds a role to an account, so it must be that account.
            abort_unless($user?->is($existing), 403);
            $invitations->accept($invitation, $user);
        } else {
            abort_if($user !== null, 403);
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'password' => $this->passwordRules(),
            ]);
            $user = $invitations->accept($invitation, null, $data);
            Auth::login($user);
            $request->session()->regenerate();
        }

        $welcome = __('Welcome. You now have the :role role.', ['role' => $invitation->role->label()]);

        if ($user->isTeamMember() && ! $user->hasPassword()) {
            return redirect()->route('account')->with('status', $welcome.' Team accounts sign in with email and password, so set a password now.');
        }

        return redirect()->route('dashboard')->with('status', $welcome);
    }
}
