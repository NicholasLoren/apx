<?php

namespace App\Livewire\Account;

use App\Support\PersonalData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Right to erasure: the signed-in user deletes their own account. This is a
 * hard delete (not D-10 archiving); consultations are anonymised, not deleted.
 */
class DeleteAccount extends Component
{
    public string $password = '';

    public bool $confirm = false;

    protected function rules(): array
    {
        // People who joined with Google or X have no password: they type their email instead.
        return [
            'password' => auth()->user()?->hasPassword()
                ? ['required', 'string', 'current_password:web']
                : ['required', 'string', fn ($attribute, $value, $fail) => strcasecmp(trim($value), auth()->user()->email) === 0 || $fail(__('Type the email address of this account.'))],
            'confirm' => ['accepted'],
        ];
    }

    protected function messages(): array
    {
        return [
            'password.required' => __('Enter your current password.'),
            'password.current_password' => __('That password is not correct.'),
            'confirm.accepted' => __('Tick the box to confirm you want to delete your account.'),
        ];
    }

    public function delete(PersonalData $data): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        // Slow down password guessing on a signed-in session.
        $key = 'delete-account:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('password', __('Too many attempts. Try again in a few minutes.'));

            return;
        }
        RateLimiter::hit($key, 600);

        $this->validate();

        // Erase first (one transaction), then end the session.
        $data->erase($user);
        Auth::guard('web')->logoutCurrentDevice(); // logout() would re-save the deleted user to cycle its remember token

        session()->invalidate();
        session()->regenerateToken();
        session()->flash('status', 'Your account and personal data have been deleted.');

        $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.account.delete-account', ['hasPassword' => auth()->user()?->hasPassword() ?? true]);
    }
}
