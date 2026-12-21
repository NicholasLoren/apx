<?php

namespace App\Support\Network;

use App\Enums\Permission;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use App\Notifications\ProfileDecided;
use App\Support\Auditor;
use App\Support\Identity\Kyc;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The professional network (FR-50 to FR-53). A profile starts as a draft;
 * its owner submits it and staff with profiles.moderate review it before it
 * is first public. Edits to a live profile stay live and land in the review
 * queue as "changed" (post-moderation), so an expert is not hidden for a day
 * over a typo; staff can take a profile down at once. Publishing will also
 * need KYC once FR-112 exists, as listings will.
 */
class Profiles
{
    public function __construct(private Auditor $auditor) {}

    public function create(User $user, string $kind): Profile
    {
        $this->allow($user->can('profiles.create'));
        if (! array_key_exists($kind, Profile::KINDS)) {
            throw ValidationException::withMessages(['kind' => __('Choose a professional, company or supplier profile.')]);
        }
        if ($kind === 'supplier' && ! $user->can('listings.create')) {
            throw ValidationException::withMessages(['kind' => __('A supplier profile is for accounts that list equipment. Ask for the Equipment supplier role first.')]);
        }
        if ($user->profiles()->withTrashed()->where('kind', $kind)->exists()) {
            throw ValidationException::withMessages(['kind' => __('You already have a :kind profile.', ['kind' => strtolower(__(Profile::KINDS[$kind]))])]);
        }

        $profile = $user->profiles()->create([
            'kind' => $kind, 'name' => $kind === 'individual' ? $user->name : __('New company'), 'status' => ProfileStatus::Draft,
        ]);
        $this->auditor->record('profile.created', $profile, ['kind' => $kind], actor: $user);

        return $profile;
    }

    /**
     * Saves the owner's changes (validated by the form). On a live profile the
     * change goes live and into the review queue.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $minerals
     * @param  list<int>  $districts
     */
    public function save(User $user, Profile $profile, array $data, array $minerals, array $districts): Profile
    {
        $this->allowOwner($user, $profile, 'profiles.update');
        if (! $profile->editable()) {
            throw ValidationException::withMessages(['profile' => __('The profile is in review. Withdraw it to make changes.')]);
        }

        return DB::transaction(function () use ($user, $profile, $data, $minerals, $districts) {
            $profile->fill($data);
            // The address follows the name until the profile has been public once; after that links must keep working.
            if ($profile->isDirty('name') && $profile->published_at === null && ! $profile->getOriginal('published_at')
                && in_array($profile->status, [ProfileStatus::Draft, ProfileStatus::Rejected], true)) {
                $profile->slug = Profile::uniqueSlug($profile->name);
            }
            $dirty = array_keys($profile->getDirty());
            $mineralsChanged = $profile->minerals()->sync($minerals);
            $districtsChanged = $profile->districts()->sync($districts);
            if (array_filter($mineralsChanged) || array_filter($districtsChanged)) {
                $dirty[] = 'coverage';
            }
            if ($dirty && $profile->status === ProfileStatus::Published) {
                $profile->changed_at = now();
            }
            $profile->save();
            if ($dirty) {
                $this->auditor->record('profile.updated', $profile, ['fields' => $dirty, 'live' => $profile->status === ProfileStatus::Published], actor: $user);
            }

            return $profile;
        });
    }

    /** What a profile still needs before it can be submitted. @return list<string> */
    public static function missing(Profile $profile): array
    {
        return array_values(array_filter([
            mb_strlen(trim((string) $profile->headline)) < 10 ? __('a headline') : null,
            mb_strlen(trim((string) $profile->bio)) < 120 ? __('an introduction of at least 120 characters') : null,
            empty($profile->disciplines) ? ($profile->isSupplier() ? __('the kinds of equipment you supply') : __('at least one discipline')) : null,
            $profile->districts()->doesntExist() ? __('the districts you work in') : null,
            ! $profile->isCompany() && $profile->years_experience === null ? __('your years of experience') : null,
        ]));
    }

    public function submit(User $user, Profile $profile): void
    {
        $this->allowOwner($user, $profile, 'profiles.update');
        if (! in_array($profile->status, [ProfileStatus::Draft, ProfileStatus::Rejected, ProfileStatus::TakenDown], true)) {
            throw ValidationException::withMessages(['profile' => __('Only a draft, or a profile sent back, can be submitted.')]);
        }
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['profile' => __('Verify your email address before submitting your profile.')]);
        }
        Kyc::ensureVerified($user, 'profile', __('publish your profile')); // FR-112
        if ($missing = static::missing($profile)) {
            throw ValidationException::withMessages(['profile' => __('Add ').implode(', ', $missing).__(' before submitting.')]);
        }

        $profile->forceFill(['status' => ProfileStatus::Pending, 'submitted_at' => now()])->save();
        $this->auditor->record('profile.submitted', $profile, actor: $user);
    }

    /** Takes a profile in review, or live, back to draft: off the index. */
    public function withdraw(User $user, Profile $profile): void
    {
        $this->allowOwner($user, $profile, 'profiles.update');
        if (! in_array($profile->status, [ProfileStatus::Pending, ProfileStatus::Published], true)) {
            return;
        }
        $profile->forceFill(['status' => ProfileStatus::Draft, 'published_at' => null, 'changed_at' => null])->save();
        $this->auditor->record('profile.withdrawn', $profile, actor: $user);
    }

    public function approve(User $staff, Profile $profile): void
    {
        $this->allowReviewer($staff, $profile);
        if ($profile->status !== ProfileStatus::Pending) {
            throw ValidationException::withMessages(['profile' => __('Only a profile in review can be approved.')]);
        }
        $profile->forceFill(['status' => ProfileStatus::Published, 'published_at' => now(), 'changed_at' => null, 'reviewed_by' => $staff->id, 'review_note' => null])->save();
        $this->decided($staff, $profile, 'profile.approved');
    }

    /** A live profile's later changes are fine as they are. */
    public function markReviewed(User $staff, Profile $profile): void
    {
        $this->allowReviewer($staff, $profile);
        if ($profile->status === ProfileStatus::Published && $profile->changed_at) {
            $profile->forceFill(['changed_at' => null, 'reviewed_by' => $staff->id])->save();
            $this->auditor->record('profile.changes_reviewed', $profile, actor: $staff);
        }
    }

    public function reject(User $staff, Profile $profile, string $reason): void
    {
        $this->allowReviewer($staff, $profile);
        $this->needsReason($reason);
        if ($profile->status !== ProfileStatus::Pending) {
            throw ValidationException::withMessages(['profile' => __('Only a profile in review can be sent back.')]);
        }
        $profile->forceFill(['status' => ProfileStatus::Rejected, 'reviewed_by' => $staff->id, 'review_note' => trim($reason)])->save();
        $this->decided($staff, $profile, 'profile.rejected', $reason);
    }

    public function takeDown(User $staff, Profile $profile, string $reason): void
    {
        $this->allowReviewer($staff, $profile);
        $this->needsReason($reason);
        if ($profile->status !== ProfileStatus::Published) {
            throw ValidationException::withMessages(['profile' => __('Only a live profile can be taken down.')]);
        }
        $profile->forceFill(['status' => ProfileStatus::TakenDown, 'published_at' => null, 'changed_at' => null, 'reviewed_by' => $staff->id, 'review_note' => trim($reason)])->save();
        $this->decided($staff, $profile, 'profile.taken_down', $reason);
    }

    /**
     * FR-51: a company invites a professional by the email of their account.
     * They must have a professional profile, and accept before they are listed.
     */
    public function invite(User $user, Profile $company, string $email, ?string $role): void
    {
        $this->allowOwner($user, $company, 'profiles.update');
        if (! $company->isCompany()) {
            throw ValidationException::withMessages(['memberEmail' => __('Only a company profile has members.')]);
        }
        $member = Profile::where('kind', 'individual')->whereHas('owner', fn ($q) => $q->where('email', trim($email)))->first();
        if (! $member) {
            throw ValidationException::withMessages(['memberEmail' => __('No professional profile uses that email. Ask them to create one first.')]);
        }
        if ($company->members()->whereKey($member->id)->exists()) {
            throw ValidationException::withMessages(['memberEmail' => __('They are already invited or a member.')]);
        }
        if ($company->members()->count() >= 100) {
            throw ValidationException::withMessages(['memberEmail' => __('A company can list up to 100 people.')]);
        }

        $company->members()->attach($member->id, ['role' => filled($role) ? mb_substr(trim($role), 0, 80) : null, 'invited_by' => $user->id]);
        $this->auditor->record('profile.member_invited', $company, ['member' => $member->id], actor: $user);
        $member->owner?->notify(new CompanyInvitation($company));
    }

    /** The professional accepts or declines; declining removes the invitation. */
    public function respond(User $user, Profile $member, Profile $company, bool $accept): void
    {
        $this->allowOwner($user, $member, 'profiles.update');
        $pivot = $member->companies()->whereKey($company->id)->first()?->pivot ?? throw ValidationException::withMessages(['profile' => __('The invitation is no longer there.')]);
        if ($accept) {
            $member->companies()->updateExistingPivot($company->id, ['accepted_at' => now()]);
        } else {
            $member->companies()->detach($company->id);
        }
        $this->auditor->record($accept ? 'profile.member_joined' : 'profile.member_declined', $company, ['member' => $member->id, 'was_accepted' => (bool) $pivot->accepted_at], actor: $user);
    }

    /** Either side can end a membership: the company removes someone, or the person leaves. */
    public function removeMember(User $user, Profile $company, Profile $member): void
    {
        $ownsCompany = $company->user_id === $user->id && $user->grant('profiles.update') !== null;
        $ownsMember = $member->user_id === $user->id && $user->grant('profiles.update') !== null;
        $this->allow($ownsCompany || $ownsMember);
        $company->members()->detach($member->id);
        $this->auditor->record('profile.member_removed', $company, ['member' => $member->id], actor: $user);
    }

    private function decided(User $staff, Profile $profile, string $action, ?string $reason = null): void
    {
        $this->auditor->record($action, $profile, array_filter(['reason' => $reason ? trim($reason) : null]), actor: $staff);
        $profile->owner?->notify(new ProfileDecided($profile));
    }

    private function needsReason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['reason' => __('Tell them why, in at least 10 characters: they see this.')]);
        }
    }

    private function allowOwner(User $user, Profile $profile, string $permission): void
    {
        $this->allow($user->mayOn($permission, $profile, 'user_id'));
    }

    private function allowReviewer(User $staff, Profile $profile): void
    {
        $this->allow($staff->can(Permission::ProfilesModerate->value) && $profile->user_id !== $staff->id);
    }

    private function allow(bool $ok): void
    {
        if (! $ok) {
            throw new AuthorizationException;
        }
    }
}
