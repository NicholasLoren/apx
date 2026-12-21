<?php

namespace App\Support\Network;

use App\Models\Listing;
use App\Models\Mine;
use App\Models\User;
use App\Support\Auditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * The mines register (FR-47). Staff add and edit mines; a mine goes public only
 * with the owner's consent recorded (who, when, how). Withdrawing consent takes
 * it down at once and clears the exact coordinates.
 */
class Mines
{
    public function __construct(private Auditor $auditor) {}

    public function publish(User $user, Mine $mine): void
    {
        $this->allow($user, 'mines.update');
        if (! $mine->hasConsent()) {
            throw ValidationException::withMessages(['mine' => __('Record the owner\'s consent first: who agreed, when and how.')]);
        }
        if ($mine->minerals()->doesntExist() || ! $mine->district_id) {
            throw ValidationException::withMessages(['mine' => __('Add the district and at least one mineral before publishing.')]);
        }
        $mine->update(['published_at' => now(), 'updated_by' => $user->id]);
        $this->auditor->record('mine.published', $mine, ['name' => $mine->name, 'consent_by' => $mine->consent_by, 'consent_on' => $mine->consent_on->toDateString()]);
    }

    public function unpublish(User $user, Mine $mine): void
    {
        $this->allow($user, 'mines.update');
        $mine->update(['published_at' => null, 'updated_by' => $user->id]);
        $this->auditor->record('mine.unpublished', $mine, ['name' => $mine->name]);
    }

    /** The owner withdrew consent: down at once, exact coordinates forgotten. */
    public function withdrawConsent(User $user, Mine $mine, string $note): void
    {
        $this->allow($user, 'mines.update');
        if (mb_strlen(trim($note)) < 10) {
            throw ValidationException::withMessages(['withdrawNote' => __('Say who withdrew consent and how, in at least 10 characters.')]);
        }
        $mine->update(['consent_withdrawn_at' => now(), 'published_at' => null, 'latitude' => null, 'longitude' => null, 'show_coordinates' => false,
            'consent_note' => trim(($mine->consent_note ? $mine->consent_note."\n" : '').__('Withdrawn ').now()->toDateString().': '.trim($note)), 'updated_by' => $user->id]);
        Listing::where('mine_id', $mine->id)->update(['mine_id' => null]);
        $this->auditor->record('mine.consent_withdrawn', $mine, ['name' => $mine->name, 'note' => trim($note)]);
    }

    /** @param list<int> $listingIds live listings to link; others are unlinked */
    public function linkListings(User $user, Mine $mine, array $listingIds): void
    {
        $this->allow($user, 'mines.update');
        $ids = Listing::whereIn('id', $listingIds)->pluck('id')->all();
        Listing::where('mine_id', $mine->id)->whereNotIn('id', $ids)->update(['mine_id' => null]);
        Listing::whereIn('id', $ids)->update(['mine_id' => $mine->id]);
        $this->auditor->record('mine.listings_linked', $mine, ['listings' => $ids]);
    }

    private function allow(User $user, string $permission): void
    {
        if (! $user->can($permission)) {
            throw new AuthorizationException;
        }
    }
}
