<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Listing;
use App\Support\HomeContent;
use App\Support\Marketplace\Listings;
use Illuminate\View\View;

/**
 * District pages (FR-22). Districts and their units are real data (D-14);
 * minerals come from the atlas links (mineral_district) and listings from the
 * marketplace. Experts are samples until profiles (FR-50) exist.
 */
class DistrictController extends Controller
{
    public function index(): View
    {
        $minerals = collect(HomeContent::minerals())
            ->flatMap(fn ($m) => array_map(fn ($slug) => [$slug, $m['name']], $m['districtSlugs']))
            ->groupBy(0)->map(fn ($rows) => $rows->pluck(1)->all());

        return view('pages.districts.index', [
            'districts' => District::withCount('counties')->orderBy('name')->get(),
            'minerals' => $minerals,
        ]);
    }

    public function show(District $district): View
    {
        $district->load(['counties' => fn ($q) => $q->orderBy('name')->withCount('subCounties'), 'counties.subCounties' => fn ($q) => $q->orderBy('name')]);

        return view('pages.districts.show', [
            'district' => $district,
            'minerals' => HomeContent::mineralsIn($district->slug),
            'listings' => Listings::cards(fn ($q) => $q->where('district_id', $district->id), fn ($l) => $l['district'] === $district->name),
            'sampleListings' => ! Listing::published()->exists(),
            'experts' => HomeContent::experts(6, fn ($q) => $q->whereHas('districts', fn ($q) => $q->whereKey($district->id)), fn ($x) => $x['place'] === $district->name),
            'sampleExperts' => HomeContent::expertsAreSamples(),
        ]);
    }
}
