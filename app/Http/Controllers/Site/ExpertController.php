<?php

namespace App\Http\Controllers\Site;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Listing;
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
            'services' => fn ($q) => $q->where('status', 'published')->orderBy('title'),
        ]);

        // FR-55: a supplier's products are its live equipment listings.
        $products = $profile->isSupplier()
            ? Listing::published()->where('owner_id', $profile->user_id)->whereHas('type', fn ($q) => $q->where('slug', 'equipment'))->with('district:id,name')->latest('published_at')->limit(24)->get()
            : collect();

        return view('pages.experts.show', ['profile' => $profile, 'preview' => $preview, 'products' => $products]);
    }

    /** FR-13: one service a provider offers, with how to order it. Owners and staff preview it before it is live. */
    public function service(Profile $profile, string $slug): View
    {
        $service = $profile->services()->where('slug', $slug)->with('service:id,slug,title')->firstOrFail();
        $user = auth()->user();
        $preview = ! $service->isPublic();
        abort_if($preview && ! ($user && ($profile->user_id === $user->id || $user->can(Permission::ProfilesModerate->value))), 404);

        return view('pages.experts.service', ['profile' => $profile->load('owner.media'), 'service' => $service, 'preview' => $preview]);
    }
}
