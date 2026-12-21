<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\ConsultationStatus;
use App\Enums\ListingStatus;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Support\Dashboard\Overview;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard home (D-11): the team's queues for staff, your own things for everyone else. */
class OverviewController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $team = $user->isTeamMember();
        $canAudit = $user->can('audit.browse');

        $data = ['user' => $user, 'team' => $team, 'canAudit' => $canAudit];

        if ($team) {
            $tiles = Overview::tiles($user);
            $flow = Overview::flow($user);

            return view('dashboard.overview', $data + [
                'tiles' => $tiles,
                'headline' => Overview::headline($tiles),
                'flow' => $flow,
                'flowSummary' => Overview::flowSummary($flow),
                'activity' => $canAudit ? AuditLog::with('actor')->latest('id')->limit(7)->get() : collect(),
            ]);
        }

        $mine = Listing::where('owner_id', $user->id);

        return view('dashboard.overview', $data + [
            'tiles' => array_values(array_filter([
                $user->grant('consultations.browse') ? [__('My consultations'), Consultation::where('user_id', $user->id)
                    ->whereIn('status', array_map(fn ($s) => $s->value, array_filter(ConsultationStatus::cases(), fn ($s) => $s->isOpen())))->count(), 'open', route('dashboard.consultations'), 'message-square'] : null,
                $user->grant('listings.browse') ? [__('My listings'), (clone $mine)->where('status', ListingStatus::Approved)->count(),
                    'live, '.(clone $mine)->where('status', ListingStatus::Pending)->count().__(' waiting for review'), route('dashboard.listings'), 'package'] : null,
                $user->grant('listings.browse') ? [__('Enquiries'), Inquiry::whereNotNull('verified_at')->whereHasMorph('subject', [Listing::class], fn ($q) => $q->where('owner_id', $user->id))->count(),
                    __('on your listings'), route('dashboard.listings'), 'inbox'] : null,
            ])),
            'mine' => $user->grant('consultations.browse') ? Consultation::where('user_id', $user->id)->latest()->limit(5)->get() : collect(),
            'activity' => AuditLog::with('actor')->where('actor_id', $user->id)->latest('id')->limit(6)->get(),
        ]);
    }
}
