<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\ProviderService;
use App\Models\Service;
use App\Support\HomeContent;
use App\Support\Lists\Lists;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Services catalogue (FR-10 to FR-12, FR-14) from Dashboard → Services. Project
 * management and expert sourcing have their own Solutions pages (FR-90, FR-100),
 * with their text from Dashboard → Pages (FR-122).
 */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('pages.services.index', [
            'categories' => $this->categories(),
            'delivery' => HomeContent::deliveryServices(),
        ]);
    }

    public function family(string $family): View
    {
        return view('pages.services.family', [
            'family' => $family,
            'name' => __(Service::FAMILIES[$family][0]),
            'lead' => __(Service::FAMILIES[$family][1]),
            'services' => $this->families()[$family] ?? collect(),
        ]);
    }

    public function show(string $slug): View
    {
        if (in_array($slug, Page::SOLUTIONS, true)) {
            return view('pages.services.'.$slug, [
                'page' => Page::published()->where('kind', 'page')->where('slug', $slug)->firstOrFail(),
            ]);
        }

        $service = Service::published()->where('slug', $slug)
            ->with(['activities', 'packages', 'minerals' => fn ($q) => $q->where('published', true)])
            ->firstOrFail();

        return view('pages.services.show', [
            'service' => $service,
            // FR-13: providers who offer work under this service, beside APXTRACT's own delivery.
            'providers' => ProviderService::public()->where('service_id', $service->id)->with('profile.owner')->orderBy('title')->get(),
            'others' => Service::published()->where('family', $service->family)->whereKeyNot($service->id)->ordered()->get(['slug', 'title', 'icon']),
        ]);
    }

    /**
     * Published offerings by category, in the list's order (FR-14). Empty
     * categories drop out; offerings without one, or whose category was
     * hidden, come last under "Other services".
     *
     * @return list<array{slug: string, name: string, services: Collection}>
     */
    private function categories(): array
    {
        $services = Service::published()->with('activities')->ordered()->get();
        $names = Lists::options('service-categories');
        $groups = $services->groupBy(fn (Service $s) => isset($names[$s->category]) ? $s->category : '');

        $sections = collect($names)->filter(fn ($name, $slug) => $groups->has($slug))
            ->map(fn ($name, $slug) => ['slug' => $slug, 'name' => $name, 'services' => $groups[$slug]])->values()->all();
        if ($groups->has('')) {
            $sections[] = ['slug' => 'other', 'name' => __('Other services'), 'services' => $groups['']];
        }

        return $sections;
    }

    /** Published offerings by family, in order, with their activities. */
    private function families()
    {
        return Service::published()->with('activities')->ordered()->get()->groupBy('family');
    }
}
