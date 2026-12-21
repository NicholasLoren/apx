<?php

namespace App\Livewire\Concerns;

use App\Enums\ConsultationStatus;
use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Working a consultation (FR-61), shared by the consultations list and a
 * consultation's page: the form (status, owner, booked time, notes), taking
 * it, and the one-step status move. Every change is audited; every action
 * re-checks the user's grant on the record.
 */
trait WorksOnConsultations
{
    public array $form = ['status' => 'new', 'assigned_to' => '', 'booked_for' => '', 'notes' => ''];

    protected function consultation(int $id, string $permission): Consultation
    {
        $c = Consultation::findOrFail($id);
        abort_unless(auth()->user()->mayOn($permission, $c), 403);

        return $c;
    }

    protected function fillForm(?Consultation $c): void
    {
        $this->form = [
            'status' => $c?->status->value ?? 'new',
            'assigned_to' => (string) ($c?->assigned_to ?? ''),
            'booked_for' => $c?->booked_for?->timezone(setting('formats.timezone'))->format('Y-m-d\\TH:i') ?? '',
            'notes' => (string) ($c?->notes ?? ''),
        ];
        $this->resetValidation();
    }

    protected function saveForm(Consultation $c, Auditor $auditor): void
    {
        abort_unless(auth()->user()->mayOn('consultations.update', $c), 403);
        $data = $this->validate([
            'form.status' => ['required', Rule::enum(ConsultationStatus::class)],
            'form.assigned_to' => ['nullable', Rule::in($this->teamIds()->map(fn ($id) => (string) $id)->all())],
            'form.booked_for' => ['nullable', 'date', Rule::requiredIf(fn () => $this->form['status'] === ConsultationStatus::Booked->value)],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ], ['form.booked_for.required' => __('Add the booked time: the client sees it.')])['form'];

        $before = ['status' => $c->status->value, 'assigned_to' => $c->assigned_to, 'booked_for' => $c->booked_for?->toIso8601String()];
        $c->forceFill([
            'status' => $data['status'],
            'assigned_to' => $data['assigned_to'] ?: null,
            'booked_for' => $data['booked_for'] ? Carbon::parse($data['booked_for'], setting('formats.timezone'))->utc() : null,
            'notes' => $data['notes'] ?: null,
        ])->save();
        $after = ['status' => $c->status->value, 'assigned_to' => $c->assigned_to, 'booked_for' => $c->booked_for?->toIso8601String()];

        $auditor->record('consultation.updated', $c, array_filter(['from' => array_diff_assoc($before, $after), 'to' => array_diff_assoc($after, $before)]));

        // The client hears when it is booked, and when a booked time moves.
        $wasBooked = $before['status'] === ConsultationStatus::Booked->value;
        if ($c->status === ConsultationStatus::Booked && (! $wasBooked || $after['booked_for'] !== $before['booked_for'])) {
            $c->notifyBooked(moved: $wasBooked);
        }
    }

    /** Take a consultation: the team member becomes its owner. */
    public function assignToMe(int $id, Auditor $auditor): void
    {
        $c = $this->consultation($id, 'consultations.update');
        abort_unless(auth()->user()->isTeamMember(), 403);
        $this->changeConsultation($c, ['assigned_to' => auth()->id()], $auditor);
        $this->toast(__('#:id is now yours.', ['id' => $c->id]));
    }

    /** One-step status move from a menu: New → Qualified, Booked → Completed. */
    public function advance(int $id, Auditor $auditor): void
    {
        $c = $this->consultation($id, 'consultations.update');
        abort_unless(auth()->user()->isTeamMember(), 403);
        $next = $c->status->next();
        abort_if($next === null, 422);
        $this->changeConsultation($c, ['status' => $next->value], $auditor);
        $this->toast(__('#:id marked as ', ['id' => $c->id]).mb_strtolower($next->label()).'.');
    }

    /** Save a change and audit what moved, the same way the form does. */
    protected function changeConsultation(Consultation $c, array $values, Auditor $auditor): void
    {
        $before = array_intersect_key(['status' => $c->status->value, 'assigned_to' => $c->assigned_to], $values);
        $c->forceFill($values)->save();
        $after = array_intersect_key(['status' => $c->status->value, 'assigned_to' => $c->assigned_to], $values);
        if ($before != $after) {
            $auditor->record('consultation.updated', $c, ['from' => $before, 'to' => $after]);
        }
    }

    /** @return Collection<int, int> people who can own a consultation */
    protected function teamIds(): Collection
    {
        return User::permission('team.member')->pluck('id')->merge(User::role('super-admin')->pluck('id'))->unique();
    }
}
