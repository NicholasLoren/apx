<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Support\Network\Profiles;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard → Profile review (FR-50): profiles waiting for their first
 * review, live profiles changed since, and the rest. Approve, send back or
 * take down, with a reason the owner sees. Needs profiles.moderate.
 */
class ProfileReview extends Component
{
    public const QUEUES = ['pending' => 'In review', 'changed' => 'Changed while live', 'live' => 'Live', 'other' => 'Sent back or taken down'];

    #[Url(except: 'pending')]
    public string $show = 'pending';

    #[Url(as: 'p', except: 0)]
    public int $selected = 0;

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::ProfilesModerate->value), 403);
    }

    private function query(string $queue)
    {
        $q = Profile::query();

        return match ($queue) {
            'changed' => $q->where('status', ProfileStatus::Published->value)->whereNotNull('changed_at'),
            'live' => $q->where('status', ProfileStatus::Published->value),
            'other' => $q->whereIn('status', [ProfileStatus::Rejected->value, ProfileStatus::TakenDown->value]),
            default => $q->where('status', ProfileStatus::Pending->value),
        };
    }

    public function select(int $id): void
    {
        $this->selected = $id;
        $this->reset('reason');
        $this->resetValidation();
    }

    private function current(): Profile
    {
        abort_unless(auth()->user()->can(Permission::ProfilesModerate->value), 403);
        $this->resetErrorBag(); // a new decision starts clean

        return Profile::findOrFail($this->selected);
    }

    public function approve(Profiles $profiles): void
    {
        $profiles->approve(auth()->user(), $this->current());
        $this->dispatch('toast', message: 'Approved. The profile is live and its owner has been told.');
    }

    public function reviewed(Profiles $profiles): void
    {
        $profiles->markReviewed(auth()->user(), $this->current());
        $this->dispatch('toast', message: 'Changes marked as reviewed.');
    }

    public function sendBack(Profiles $profiles): void
    {
        $profiles->reject(auth()->user(), $this->current(), $this->reason);
        $this->reset('reason');
        $this->dispatch('toast', message: 'Sent back with your reason.');
    }

    public function takeDown(Profiles $profiles): void
    {
        $profiles->takeDown(auth()->user(), $this->current(), $this->reason);
        $this->reset('reason');
        $this->dispatch('toast', message: 'Taken down. Its owner has been told why.');
    }

    public function render()
    {
        $show = array_key_exists($this->show, self::QUEUES) ? $this->show : 'pending';
        $items = $this->query($show)->with('owner:id,name,email')->orderBy($show === 'pending' ? 'submitted_at' : ($show === 'changed' ? 'changed_at' : 'updated_at'), $show === 'live' ? 'desc' : 'asc')->limit(200)->get();
        $profile = $this->selected ? Profile::with('owner.media', 'media', 'districts', 'minerals')->find($this->selected) : null;

        return view('livewire.dashboard.profile-review', [
            'items' => $items,
            'counts' => collect(self::QUEUES)->map(fn ($l, $k) => $this->query($k)->count())->all(),
            'show' => $show,
            'profile' => $profile,
            'own' => $profile && $profile->user_id === auth()->id(),
        ]);
    }
}
