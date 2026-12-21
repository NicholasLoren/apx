<?php

namespace App\Support\Work;

use App\Models\Profile;
use App\Models\ServiceOrder;
use App\Models\SourcingBrief;
use App\Models\SourcingCandidate;
use App\Models\User;
use App\Notifications\SourcingBriefUpdated;
use App\Support\Auditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sourcing briefs and shortlists (FR-101). The team (service-orders.update on
 * every order) writes a brief for a client, attaches live profiles with a note,
 * and shares it. Only that client sees it; they accept or reject each
 * candidate with a comment, and hiring an accepted one opens an expert-hire
 * order (FR-70).
 */
class SourcingBriefs
{
    public function __construct(private Auditor $auditor, private ServiceOrders $orders) {}

    public function create(User $staff, string $clientEmail, string $title, string $brief): SourcingBrief
    {
        $this->allowTeam($staff);
        $client = User::where('email', trim($clientEmail))->first();
        if (! $client) {
            throw ValidationException::withMessages(['clientEmail' => __('No account uses that email. Ask the client to sign up first.')]);
        }
        $b = SourcingBrief::create(['client_id' => $client->id, 'title' => $this->text($title, 'title', 160, 5), 'brief' => $this->text($brief, 'brief', 5000, 20), 'created_by' => $staff->id]);
        $this->auditor->record('sourcing.created', $b, ['client' => $client->id], actor: $staff);

        return $b;
    }

    public function update(User $staff, SourcingBrief $b, string $title, string $brief): void
    {
        $this->allowTeam($staff);
        $b->update(['title' => $this->text($title, 'title', 160, 5), 'brief' => $this->text($brief, 'brief', 5000, 20)]);
    }

    public function addCandidate(User $staff, SourcingBrief $b, Profile $profile, string $note): SourcingCandidate
    {
        $this->allowTeam($staff);
        $this->open($b);
        if (! $profile->isPublic()) {
            throw ValidationException::withMessages(['candidate' => __('Only live profiles can go on a shortlist.')]);
        }
        if ($b->candidates()->where('profile_id', $profile->id)->exists()) {
            throw ValidationException::withMessages(['candidate' => __(':name is on the shortlist already.', ['name' => $profile->name])]);
        }
        $c = $b->candidates()->create(['profile_id' => $profile->id, 'note' => trim($note) ?: null]);
        $this->auditor->record('sourcing.candidate_added', $b, ['profile' => $profile->id], actor: $staff);

        return $c;
    }

    public function removeCandidate(User $staff, SourcingCandidate $c): void
    {
        $this->allowTeam($staff);
        if ($c->service_order_id) {
            throw ValidationException::withMessages(['candidate' => __('The client hired this candidate: the order stays.')]);
        }
        $c->delete();
    }

    public function share(User $staff, SourcingBrief $b): void
    {
        $this->allowTeam($staff);
        $this->open($b);
        if ($b->candidates()->doesntExist()) {
            throw ValidationException::withMessages(['brief' => __('Add at least one candidate before sharing.')]);
        }
        $first = $b->shared_at === null;
        $b->update(['status' => 'shared', 'shared_at' => $b->shared_at ?? now()]);
        $this->auditor->record('sourcing.shared', $b, ['candidates' => $b->candidates()->count()], actor: $staff);
        $b->client?->notify(new SourcingBriefUpdated($b, $first ? 'shared' : 'updated'));
    }

    public function decide(User $client, SourcingCandidate $c, bool $accept, string $comment): void
    {
        $b = $c->brief;
        $this->allowClient($client, $b);
        $this->open($b);
        if (! $accept && mb_strlen(trim($comment)) < 5) {
            throw ValidationException::withMessages(['comment.'.$c->id => __('Tell the team why, so the next suggestions fit better.')]);
        }
        $c->update(['decision' => $accept ? 'accepted' : 'rejected', 'comment' => trim($comment) ?: null, 'decided_at' => now()]);
        $this->auditor->record('sourcing.decided', $b, ['profile' => $c->profile_id, 'decision' => $c->decision], actor: $client);
        $this->tellTeam($b, 'decided', $client);
    }

    public function hire(User $client, SourcingCandidate $c): ServiceOrder
    {
        $b = $c->brief;
        $this->allowClient($client, $b);
        $this->open($b);
        if ($c->decision !== 'accepted' || $c->service_order_id) {
            throw ValidationException::withMessages(['candidate' => __('Accept the candidate first; each can be hired once from a brief.')]);
        }

        return DB::transaction(function () use ($client, $c, $b) {
            $order = $this->orders->hire($client, $c->profile, $b->title, $b->brief.($c->comment ? "\n\nNote: ".$c->comment : ''));
            $c->update(['service_order_id' => $order->id]);
            $this->auditor->record('sourcing.hired', $b, ['profile' => $c->profile_id, 'order' => $order->reference], actor: $client);

            return $order;
        });
    }

    public function close(User $user, SourcingBrief $b): void
    {
        $this->isTeam($user) || $this->allowClient($user, $b);
        $b->update(['status' => 'closed', 'closed_at' => now()]);
        $this->auditor->record('sourcing.closed', $b, [], actor: $user);
    }

    public function isTeam(User $user): bool
    {
        return $this->orders->isTeam($user);
    }

    public function canSee(User $user, SourcingBrief $b): bool
    {
        return $this->isTeam($user) || ($b->client_id === $user->id && $b->shared_at !== null);
    }

    private function tellTeam(SourcingBrief $b, string $event, User $actor): void
    {
        $b->author?->notify(new SourcingBriefUpdated($b, $event, $actor));
    }

    private function open(SourcingBrief $b): void
    {
        if ($b->status === 'closed') {
            throw ValidationException::withMessages(['brief' => __('This brief is closed.')]);
        }
    }

    private function allowTeam(User $user): void
    {
        if (! $this->isTeam($user)) {
            throw new AuthorizationException;
        }
    }

    private function allowClient(User $user, SourcingBrief $b): bool
    {
        if ($b->client_id !== $user->id || $b->shared_at === null) {
            throw new AuthorizationException;
        }

        return true;
    }

    private function text(string $value, string $field, int $max, int $min): string
    {
        $value = trim($value);
        if (mb_strlen($value) < $min || mb_strlen($value) > $max) {
            throw ValidationException::withMessages([$field => __('Write between :min and :max characters.', ['min' => $min, 'max' => $max])]);
        }

        return $value;
    }
}
