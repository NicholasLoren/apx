<?php

namespace App\Support\Marketplace;

use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\ConfirmInquiry;
use App\Notifications\InquiryReceived;
use Illuminate\Support\Facades\Notification;

/**
 * Enquiries on listings (FR-44) and on expert and company profiles (FR-53,
 * where they can also be requests to hire). A signed-in, verified user's
 * enquiry goes to the owner at once; a guest confirms their email first.
 */
class Inquiries
{
    /** @param array{name: string, email: string, phone: ?string, body: string, intent?: string} $data */
    public function create(Listing|Profile $subject, array $data, ?User $user): Inquiry
    {
        $inquiry = new Inquiry($data + ['user_id' => $user?->id]);
        $inquiry->subject()->associate($subject);
        $inquiry->save();

        if ($user?->hasVerifiedEmail() && strcasecmp($user->email, $data['email']) === 0) {
            $this->deliver($inquiry);
        } else {
            Notification::route('mail', [$data['email'] => $data['name']])->notify(new ConfirmInquiry($inquiry));
        }

        return $inquiry;
    }

    /** Marks the enquiry verified and tells the seller. Safe to call twice. */
    public function deliver(Inquiry $inquiry): void
    {
        if ($inquiry->verified_at) {
            return;
        }
        $inquiry->forceFill(['verified_at' => now()])->save();
        $inquiry->subject?->owner?->notify(new InquiryReceived($inquiry));
    }
}
