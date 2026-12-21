<?php

namespace App\Support\Network;

use App\Enums\Permission;
use App\Models\Profile;
use App\Models\ProviderService;
use App\Models\User;
use App\Notifications\ProviderServiceDecided;
use App\Support\Auditor;
use App\Support\Identity\Kyc;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Services from providers (FR-13). A provider drafts and submits; staff with
 * profiles.moderate approve or send back. Changing the price or scope of a
 * live service sends it back to review, off the site until approved.
 */
class ProviderServices
{
    /** Changes to these take a live service back to review. */
    private const REVIEWED = ['title', 'scope', 'deliverables', 'price_minor', 'currency'];

    public function __construct(private Auditor $auditor) {}

    public function save(User $user, Profile $profile, ?ProviderService $service, array $data): ProviderService
    {
        $this->allowOwner($user, $profile);
        if ($service && $service->profile_id !== $profile->id) {
            throw new AuthorizationException;
        }
        if ($service?->status === 'pending') {
            throw ValidationException::withMessages(['service' => __('It is in review. Withdraw it to make changes.')]);
        }

        return DB::transaction(function () use ($user, $profile, $service, $data) {
            $service ??= new ProviderService(['profile_id' => $profile->id, 'status' => 'draft']);
            $service->fill($data);
            $backToReview = $service->exists && $service->status === 'published' && $service->isDirty(self::REVIEWED);
            if ($backToReview) {
                $service->status = 'pending';
                $service->submitted_at = now();
            }
            $service->save();
            $this->auditor->record($service->wasRecentlyCreated ? 'provider_service.created' : 'provider_service.updated', $service, ['back_to_review' => $backToReview], actor: $user);

            return $service;
        });
    }

    public function submit(User $user, ProviderService $service): void
    {
        $this->allowOwner($user, $service->profile);
        if (! in_array($service->status, ['draft', 'rejected'], true)) {
            throw ValidationException::withMessages(['service' => __('Only a draft, or a service sent back, can be submitted.')]);
        }
        Kyc::ensureVerified($user, 'service', __('offer a service'));
        if (! $service->profile->isPublic()) {
            throw ValidationException::withMessages(['service' => __('Your profile needs to be live before you can offer services.')]);
        }
        $service->update(['status' => 'pending', 'submitted_at' => now()]);
        $this->auditor->record('provider_service.submitted', $service, actor: $user);
    }

    public function withdraw(User $user, ProviderService $service): void
    {
        $this->allowOwner($user, $service->profile);
        $service->update(['status' => 'draft', 'published_at' => null]);
        $this->auditor->record('provider_service.withdrawn', $service, actor: $user);
    }

    public function delete(User $user, ProviderService $service): void
    {
        $this->allowOwner($user, $service->profile);
        $service->delete();
        $this->auditor->record('provider_service.deleted', $service, actor: $user);
    }

    public function approve(User $staff, ProviderService $service): void
    {
        $this->allowReviewer($staff, $service);
        $this->expectPending($service);
        $service->update(['status' => 'published', 'published_at' => $service->published_at ?? now(), 'reviewed_by' => $staff->id, 'review_note' => null]);
        $this->auditor->record('provider_service.approved', $service);
        $service->profile->owner?->notify(new ProviderServiceDecided($service, true));
    }

    public function reject(User $staff, ProviderService $service, string $reason): void
    {
        $this->allowReviewer($staff, $service);
        $this->expectPending($service);
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['reason' => __('Tell them why, in at least 10 characters: they see this.')]);
        }
        $service->update(['status' => 'rejected', 'published_at' => null, 'reviewed_by' => $staff->id, 'review_note' => trim($reason)]);
        $this->auditor->record('provider_service.rejected', $service, ['reason' => trim($reason)]);
        $service->profile->owner?->notify(new ProviderServiceDecided($service, false));
    }

    private function allowOwner(User $user, Profile $profile): void
    {
        if (! $user->mayOn('profiles.update', $profile, 'user_id')) {
            throw new AuthorizationException;
        }
    }

    private function allowReviewer(User $staff, ProviderService $service): void
    {
        if (! $staff->can(Permission::ProfilesModerate->value) || $service->profile->user_id === $staff->id) {
            throw new AuthorizationException;
        }
    }

    private function expectPending(ProviderService $service): void
    {
        if ($service->status !== 'pending') {
            throw ValidationException::withMessages(['service' => __('This service is not waiting for review.')]);
        }
    }
}
