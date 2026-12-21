<?php

namespace App\Livewire\Dashboard;

use App\Enums\Scope;
use App\Livewire\Concerns\ShowsRecord;
use App\Models\Listing;
use App\Models\ListingCheck;
use App\Support\Auditor;
use App\Support\Marketplace\Vetting;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A listing's page (FR-41): photos, details, reports, enquiries, seller and activity. Editing is on its own page. */
class ListingRecord extends Component
{
    use ShowsRecord;

    #[Locked]
    public int $listingId;

    /** FR-46: a check being recorded. */
    public string $checkKind = 'assay';

    public string $checkedBy = 'laboratory';

    public string $checkerName = '';

    public string $reference = '';

    public string $checkedOn = '';

    public string $expiresOn = '';

    public string $note = '';

    public string $withdrawReason = '';

    public function mount(Listing $listing): void
    {
        abort_unless(auth()->user()->mayOn('listings.view', $listing, 'owner_id'), 403);
        $this->listingId = $listing->id;
    }

    public function recordCheck(Vetting $vetting): void
    {
        $vetting->record(auth()->user(), Listing::findOrFail($this->listingId), [
            'kind' => $this->checkKind, 'checked_by' => $this->checkedBy, 'checker_name' => $this->checkerName, 'reference' => $this->reference,
            'checked_on' => $this->checkedOn ?: today()->toDateString(), 'expires_on' => $this->expiresOn ?: null, 'note' => $this->note,
        ]);
        $this->reset('checkerName', 'reference', 'checkedOn', 'expiresOn', 'note');
        $this->toast(__('Check recorded. It shows on the listing with its date and who made it.'));
    }

    public function withdrawCheck(Vetting $vetting, int $id): void
    {
        $vetting->withdraw(auth()->user(), ListingCheck::where('listing_id', $this->listingId)->findOrFail($id), $this->withdrawReason);
        $this->reset('withdrawReason');
        $this->toast(__('Check withdrawn.'));
    }

    public function trash(Auditor $auditor)
    {
        $listing = Listing::findOrFail($this->listingId);
        abort_unless(auth()->user()->mayOn('listings.delete', $listing, 'owner_id'), 403);
        $listing->delete();
        $auditor->record('listing.trashed', $listing, ['title' => $listing->title]);
        session()->flash('toast', "\"{$listing->title}\" moved to the trash. Restore from Trash within 30 days.");

        return $this->redirectRoute('dashboard.listings', navigate: true);
    }

    public function render()
    {
        $me = auth()->user();
        $listing = Listing::with('type', 'district', 'owner', 'media', 'minerals', 'moderator:id,name')->findOrFail($this->listingId);
        abort_unless($me->mayOn('listings.view', $listing, 'owner_id'), 403);

        $seesEnquiries = $me->mayOn('listings.update', $listing, 'owner_id');
        $tabs = ['overview' => __('Overview')]
            + ($seesEnquiries ? ['enquiries' => __('Enquiries')] : [])
            + ($me->can('audit.browse') ? ['activity' => __('Activity')] : []);
        $tab = $this->pickTab($tabs);
        $scope = $me->grant('listings.browse');

        return view('livewire.dashboard.listing-record', [
            'listing' => $listing,
            'tabs' => $tabs,
            'near' => $this->neighbours($scope ? Listing::query()->when($scope === Scope::Own, fn ($q) => $q->where('owner_id', $me->id))->latest('updated_at')->orderByDesc('id') : null, $listing->id),
            'enquiries' => $seesEnquiries ? $listing->inquiries()->whereNotNull('verified_at')->latest()->limit(50)->get() : collect(),
            'activity' => $tab === 'activity' ? $this->activity($listing) : collect(),
            'vetting' => Vetting::summary($listing),
            'checks' => $me->can('listings.moderate') ? $listing->checks()->with('recorder:id,name')->latest('checked_on')->get() : collect(),
            'flags' => $me->can('listings.moderate') ? Moderation::flags($listing) : [],
            'can' => [
                'update' => $me->mayOn('listings.update', $listing, 'owner_id'),
                'delete' => $me->mayOn('listings.delete', $listing, 'owner_id'),
                'moderate' => $me->can('listings.moderate') && $listing->owner_id !== $me->id,
                'seller' => $listing->owner && $me->mayOn('users.view', $listing->owner, 'id'),
            ],
        ]);
    }
}
