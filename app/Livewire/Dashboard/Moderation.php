<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Listing;
use App\Support\Marketplace\Listings;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Listing moderation queue (FR-43): approve, reject with a reason, or take down. Oldest first. */
class Moderation extends Component
{
    use WithPagination;

    #[Url(except: 'pending')]
    public string $status = 'pending';

    #[Url(as: 'l', except: null)]
    public ?int $viewing = null;

    /** 'reject' or 'takedown' while the reason dialog is open. */
    public ?string $deciding = null;

    public string $reason = '';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::ListingsModerate->value), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(int $id, Listings $listings): void
    {
        $listing = Listing::findOrFail($id);
        $listings->approve(auth()->user(), $listing);
        $this->viewing = null;
        $this->notice = "\"{$listing->title}\" is live. The seller has been emailed.";
    }

    public function decide(string $kind): void
    {
        abort_unless(in_array($kind, ['reject', 'takedown'], true) && $this->viewing, 422);
        $this->deciding = $kind;
        $this->reason = '';
        $this->resetValidation();
    }

    public function confirm(Listings $listings): void
    {
        $this->resetValidation();
        $listing = Listing::findOrFail($this->viewing);
        match ($this->deciding) {
            'reject' => $listings->reject(auth()->user(), $listing, $this->reason),
            'takedown' => $listings->takeDown(auth()->user(), $listing, $this->reason),
            default => abort(422),
        };
        $this->notice = $this->deciding === 'reject'
            ? "\"{$listing->title}\" sent back to the seller with your reason."
            : "\"{$listing->title}\" was taken down and is no longer public.";
        $this->deciding = null;
        $this->viewing = null;
    }

    public function render()
    {
        $tabs = ['pending' => 'Waiting', 'approved' => 'Live', 'rejected' => 'Rejected', 'taken_down' => 'Taken down'];
        $viewed = $this->viewing ? Listing::with('type', 'district', 'owner', 'minerals', 'intentRows', 'media', 'moderator')->find($this->viewing) : null;

        return view('livewire.dashboard.moderation', [
            'tabs' => $tabs,
            'counts' => ['pending' => Listing::where('status', 'pending')->count()],
            'rows' => Listing::with('type', 'district', 'owner', 'media')
                ->where('status', array_key_exists($this->status, $tabs) ? $this->status : 'pending')
                ->orderBy($this->status === 'pending' ? 'submitted_at' : 'updated_at', $this->status === 'pending' ? 'asc' : 'desc')
                ->paginate(20),
            'viewed' => $viewed,
        ]);
    }
}
