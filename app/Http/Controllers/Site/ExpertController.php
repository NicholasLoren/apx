<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use Illuminate\View\View;

/** An expert or company profile (FR-50, FR-51). Owners and staff can preview one that is not live. */
class ExpertController extends Controller
{
    public function show(Profile $profile): View
    {
        $user = auth()->user();
        $preview = ! $profile->isPublic();
        abort_if($preview && ! ($user && ($profile->user_id === $user->id || $user->mayOn('profiles.view', $profile, 'user_id'))), 404);

        $profile->load([
            'districts', 'minerals', 'owner.media', 'media',
            'members' => fn ($q) => $q->wherePivotNotNull('accepted_at')->published()->with('owner.media', 'districts'),
            'companies' => fn ($q) => $q->wherePivotNotNull('accepted_at')->published()->with('media'),
        ]);

        return view('pages.experts.show', ['profile' => $profile, 'preview' => $preview]);
    }
}
