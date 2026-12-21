<?php

namespace App\Livewire\Account;

use App\Enums\Role;
use App\Models\RoleRequest;
use App\Support\Auditor;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** FR-111: ask to work on APXTRACT as a professional, company or lister. Staff decide. */
class RequestRole extends Component
{
    public string $role = '';

    public string $note = '';

    public bool $sent = false;

    public function submit(Auditor $auditor): void
    {
        $user = auth()->user();
        $open = $this->available();

        $data = $this->validate([
            'role' => ['required', Rule::in(array_map(fn (Role $r) => $r->value, $open))],
            'note' => ['required', 'string', 'min:20', 'max:2000'],
        ], [
            'role.in' => __('Choose one of the roles listed.'),
            'note.min' => __('Tell us a little more: at least 20 characters.'),
        ]);

        $request = RoleRequest::create(['user_id' => $user->id, 'role' => $data['role'], 'note' => $data['note']]);
        $auditor->record('role_request.created', $user, ['role' => $data['role'], 'request_id' => $request->id]);

        $this->reset('role', 'note');
        $this->sent = true;
    }

    /** Requestable roles the user neither holds nor has asked for. */
    private function available(): array
    {
        $user = auth()->user();
        $pending = $user->roleRequests()->pending()->pluck('role')->map(fn ($r) => $r instanceof Role ? $r : Role::from($r));

        return array_values(array_filter(Role::requestable(),
            fn (Role $r) => ! $user->hasRole($r->value) && ! $pending->contains($r)));
    }

    public function render()
    {
        return view('livewire.account.request-role', [
            'available' => $this->available(),
            'requests' => auth()->user()->roleRequests()->latest()->limit(5)->get(),
        ]);
    }
}
