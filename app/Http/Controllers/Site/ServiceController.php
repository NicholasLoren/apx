<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\HomeContent;
use Illuminate\View\View;

/**
 * Services catalogue (FR-10, FR-11, FR-12) from Dashboard → Services. Project
 * management and expert sourcing have their own Solutions pages (FR-90, FR-100).
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('pages.services.index', [
            'families' => $this->families(),
            'delivery' => HomeContent::deliveryServices(),
        ]);
    }

    public function family(string $family): View
    {
        return view('pages.services.family', [
            'family' => $family,
            'name' => Service::FAMILIES[$family][0],
            'lead' => Service::FAMILIES[$family][1],
            'services' => $this->families()[$family] ?? collect(),
        ]);
    }

    public function show(string $slug): View
    {
        if ($slug === 'project-management') {
            return view('pages.services.project-management', ['benefits' => HomeContent::pmBenefits(), 'includes' => HomeContent::service($slug)['includes']]);
        }
        if ($slug === 'expert-sourcing') {
            return view('pages.services.expert-sourcing', ['steps' => HomeContent::sourcingSteps(), 'why' => HomeContent::sourcingWhy()]);
        }

        $service = Service::published()->where('slug', $slug)
            ->with(['activities', 'packages', 'minerals' => fn ($q) => $q->where('published', true)])
            ->firstOrFail();

        return view('pages.services.show', [
            'service' => $service,
            'others' => Service::published()->where('family', $service->family)->whereKeyNot($service->id)->ordered()->get(['slug', 'title', 'icon']),
        ]);
    }

    /** Published offerings by family, in order, with their activities. */
    private function families()
    {
        return Service::published()->with('activities')->ordered()->get()->groupBy('family');
    }
}
