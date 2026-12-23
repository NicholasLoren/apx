<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\GeoFeature;
use App\Models\LocalPrice;
use App\Support\HomeContent;
use App\Support\Marketplace\Listings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Atlas (FR-20, FR-21) and prices (FR-31). Experts are live profiles once any is published (FR-50), samples before. */
class AtlasController extends Controller
{
    public function index(Request $request): View
    {
        $groups = HomeContent::mineralGroups();
        $minerals = HomeContent::minerals();

        // FR-20: the district filter narrows the set; only districts with a mineral are offered.
        $districts = District::whereIn('slug', collect($minerals)->pluck('districtSlugs')->flatten()->unique())
            ->orderBy('name')->pluck('name', 'slug')->all();
        $district = array_key_exists((string) $request->query('district'), $districts) ? (string) $request->query('district') : null;

        return view('pages.atlas.index', [
            'minerals' => $district ? array_values(array_filter($minerals, fn ($m) => in_array($district, $m['districtSlugs'], true))) : $minerals,
            'total' => count($minerals),
            'groups' => $groups,
            'group' => array_key_exists((string) $request->query('group'), $groups) ? $request->query('group') : 'all',
            'districts' => $districts,
            'district' => $district,
            'points' => $this->mapPoints($minerals, $district),
            'features' => $this->features(),
        ]);
    }

    public function show(string $slug): View
    {
        $mineral = HomeContent::mineral($slug) ?? abort(404);

        return view('pages.atlas.show', [
            'mineral' => $mineral,
            'districts' => array_combine($mineral['districtSlugs'], $mineral['districtList']),
            'listings' => Listings::cards(fn ($q) => $q->whereHas('minerals', fn ($q) => $q->where('slug', $slug)), fn ($l) => $l['mineral'] === $slug),
            'localPrices' => $this->localPrices($slug),
            'points' => $this->mapPoints([$mineral]),
            'features' => $this->features($slug),
            'experts' => HomeContent::experts(6, fn ($q) => $q->whereHas('minerals', fn ($q) => $q->where('slug', $slug)), fn ($x) => in_array($slug, $x['minerals'], true)),
        ]);
    }

    /**
     * FR-23: a marker for each district these minerals are recorded in, at its
     * approximate centre, listing the minerals there. With a district chosen,
     * the others stay on the map but fade.
     *
     * @return list<array{name: string, slug: string, lat: float, lng: float, url: string, minerals: list<array{name: string, url: string}>, selected?: bool}>
     */
    private function mapPoints(array $minerals, ?string $selected = null): array
    {
        $by = [];
        foreach ($minerals as $m) {
            foreach ($m['districtSlugs'] as $slug) {
                $by[$slug][] = ['name' => $m['name'], 'url' => route('atlas.show', $m['slug'])];
            }
        }

        return District::whereIn('slug', array_keys($by))->whereNotNull('latitude')->whereNotNull('longitude')
            ->orderBy('name')->get(['slug', 'name', 'latitude', 'longitude'])
            ->map(fn (District $d) => [
                'name' => $d->name, 'slug' => $d->slug, 'lat' => (float) $d->latitude, 'lng' => (float) $d->longitude,
                'url' => route('districts.show', $d->slug), 'minerals' => $by[$d->slug],
            ] + ($selected ? ['selected' => $d->slug === $selected] : []))->all();
    }

    /** FR-24: the cited geology points, of one mineral or all. @return list<array<string, mixed>> */
    private function features(?string $mineral = null): array
    {
        return GeoFeature::where('published', true)->with('mineral:id,slug,name,published', 'district:id,name')
            ->when($mineral, fn ($q) => $q->whereHas('mineral', fn ($q) => $q->where('slug', $mineral)))
            ->orderBy('name')->limit(2000)->get()->map->toMap()->all();
    }

    /**
     * FR-35: the latest local buying price at each place in the last year, at
     * most six, newest first. Shown in their own card, never with the benchmark.
     */
    private function localPrices(string $slug)
    {
        return LocalPrice::whereHas('mineral', fn ($q) => $q->where('slug', $slug)->where('published', true))
            ->where('recorded_on', '>=', now()->subMonths(LocalPrice::SHOWN_FOR_MONTHS)->toDateString())
            ->with('district:id,name')->orderByDesc('recorded_on')->orderByDesc('id')->limit(200)->get()
            ->unique(fn (LocalPrice $p) => $p->district_id.'|'.mb_strtolower((string) $p->place))->take(6)->values();
    }

    public function prices(): View
    {
        return view('pages.prices', ['minerals' => HomeContent::minerals()]);
    }
}
