<?php

namespace App\Support\Marketplace;

use App\Enums\ListingStatus;
use App\Enums\Permission;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\ListingDecided;
use App\Support\Auditor;
use App\Support\Exchange\Alerts;
use App\Support\HomeContent;
use App\Support\Identity\Kyc;
use App\Support\Lists\Lists;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Listing lifecycle (FR-41, FR-43). Owners submit and withdraw; moderators
 * approve, reject with a reason, or take down. Every step is audited and the
 * owner is told about each decision.
 */
class Listings
{
    public function __construct(private Auditor $auditor) {}

    /**
     * Cards for a page section (atlas, district): approved listings the query
     * narrows, newest first. Until the first real listing is approved, the
     * sample listings the filter keeps show instead, as on the marketplace.
     *
     * @param  Closure(Builder): mixed  $narrow
     * @param  Closure(array): bool  $sample
     * @return list<array<string, mixed>>
     */
    public static function cards(Closure $narrow, Closure $sample, int $limit = 6): array
    {
        if (! Listing::published()->exists()) {
            return array_values(array_filter(HomeContent::listings(), $sample));
        }

        return Listing::published()->with('type', 'district', 'media')->tap($narrow)
            ->latest('published_at')->limit($limit)->get()->map->card()->all();
    }

    /** What a listing needs before moderators see it. @return list<string> */
    public static function missing(Listing $listing): array
    {
        $listing->loadMissing('type', 'minerals', 'intentRows');

        return array_values(array_filter([
            mb_strlen((string) $listing->title) < 10 ? __('a title of at least 10 characters') : null,
            mb_strlen(strip_tags((string) $listing->body)) < 80 ? __('a description of at least 80 characters') : null,
            ! $listing->district_id ? __('the district') : null,
            $listing->intentRows->isEmpty() ? __('what you offer: sale, lease or joint venture') : null,
            $listing->type?->slug !== 'equipment' && $listing->minerals->isEmpty() ? __('at least one mineral') : null,
            $listing->getMedia('images')->isEmpty() ? __('at least one photo') : null,
            // FR-48: an offer that can be ordered needs its trading terms.
            $listing->isOrderableType() && ! $listing->payment_methods ? __('how buyers can pay') : null,
            $listing->isOrderableType() && ! $listing->fulfilment ? __('how the goods change hands') : null,
            ...self::missingDocuments($listing),
        ]));
    }

    /** FR-49: the documents this listing's type needs, by name, that are not uploaded yet. @return list<string> */
    public static function missingDocuments(Listing $listing): array
    {
        $have = $listing->getMedia('documents')->map(fn ($m) => $m->getCustomProperty('kind', 'other'))->all();
        $names = Lists::names('document-kinds');

        return array_values(array_map(fn ($k) => __('a PDF of the ').mb_strtolower($names[$k] ?? $k),
            array_diff($listing->type?->required_documents ?? [], $have)));
    }

    public function submit(User $owner, Listing $listing): void
    {
        $this->ownerGuard($owner, $listing, 'listings.update');
        if (! $listing->status->editable()) {
            throw ValidationException::withMessages(['listing' => __('Only drafts and rejected listings can be submitted.')]);
        }
        if (! $owner->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['listing' => __('Verify your email address before submitting a listing.')]);
        }
        Kyc::ensureVerified($owner, 'listing', __('submit a listing')); // FR-112
        if ($missing = static::missing($listing)) {
            throw ValidationException::withMessages(['listing' => __('Add ').implode(', ', $missing).__(' before submitting.')]);
        }

        $listing->forceFill(['status' => ListingStatus::Pending, 'submitted_at' => now()])->save();
        $this->auditor->record('listing.submitted', $listing, actor: $owner);
    }

    /** Take a live or waiting listing back to draft, so the owner can edit it. */
    public function withdraw(User $owner, Listing $listing): void
    {
        $this->ownerGuard($owner, $listing, 'listings.update');
        if (! in_array($listing->status, [ListingStatus::Pending, ListingStatus::Approved], true)) {
            return;
        }

        $listing->forceFill(['status' => ListingStatus::Draft, 'published_at' => null])->save();
        $this->auditor->record('listing.withdrawn', $listing, actor: $owner);
    }

    public function approve(User $moderator, Listing $listing): void
    {
        $this->moderatorGuard($moderator, $listing);
        if ($listing->status !== ListingStatus::Pending) {
            throw ValidationException::withMessages(['listing' => __('Only listings in review can be approved.')]);
        }

        $listing->forceFill([
            'status' => ListingStatus::Approved, 'published_at' => now(),
            'rejection_reason' => null, 'moderated_by' => $moderator->id,
        ])->save();
        $this->decided($moderator, $listing, 'listing.approved');
        Alerts::published($listing); // FR-77
    }

    public function reject(User $moderator, Listing $listing, string $reason): void
    {
        $this->moderatorGuard($moderator, $listing);
        $this->needsReason($reason);
        if ($listing->status !== ListingStatus::Pending) {
            throw ValidationException::withMessages(['listing' => __('Only listings in review can be rejected.')]);
        }

        $listing->forceFill(['status' => ListingStatus::Rejected, 'rejection_reason' => trim($reason), 'moderated_by' => $moderator->id])->save();
        $this->decided($moderator, $listing, 'listing.rejected', $reason);
    }

    /** Immediate removal of a live listing (FR-43). */
    public function takeDown(User $moderator, Listing $listing, string $reason): void
    {
        $this->moderatorGuard($moderator, $listing);
        $this->needsReason($reason);
        if ($listing->status !== ListingStatus::Approved) {
            throw ValidationException::withMessages(['listing' => __('Only live listings can be taken down.')]);
        }

        $listing->forceFill([
            'status' => ListingStatus::TakenDown, 'published_at' => null,
            'rejection_reason' => trim($reason), 'moderated_by' => $moderator->id,
        ])->save();
        $this->decided($moderator, $listing, 'listing.taken_down', $reason);
    }

    private function decided(User $moderator, Listing $listing, string $action, ?string $reason = null): void
    {
        $this->auditor->record($action, $listing, array_filter(['title' => $listing->title, 'reason' => $reason]), $moderator);
        $listing->owner?->notify(new ListingDecided($listing));
    }

    private function needsReason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['reason' => __('Give a reason the seller can act on (at least 10 characters).')]);
        }
    }

    private function ownerGuard(User $owner, Listing $listing, string $permission): void
    {
        if (! $owner->mayOn($permission, $listing, 'owner_id')) {
            throw new AuthorizationException;
        }
    }

    private function moderatorGuard(User $moderator, Listing $listing): void
    {
        if (! $moderator->can(Permission::ListingsModerate->value) || $moderator->id === $listing->owner_id) {
            throw new AuthorizationException;
        }
    }
}
