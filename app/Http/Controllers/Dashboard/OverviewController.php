<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\AuditLog;
use App\Models\Consultation;
use App\Support\Dashboard\Queues;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard home (D-11): the team's queues for staff, your own requests for everyone else. */
class OverviewController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.overview', [
            'user' => $user,
            'counts' => Queues::counts($user),
            'mine' => $user->grant('consultations.browse')
                ? Consultation::where('user_id', $user->id)->latest()->limit(5)->get()
                : collect(),
            'canAudit' => $user->can('audit.browse'),
            'activity' => $user->can('audit.browse')
                ? AuditLog::with('actor')->latest('id')->limit(8)->get()
                : collect(),
        ]);
    }
}
