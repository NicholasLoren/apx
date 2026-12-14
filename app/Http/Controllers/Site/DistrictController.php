<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Support\HomeContent;
use Illuminate\View\View;

/** District pages (FR-22). Districts and their units are real data (D-14); minerals are sample. */
class DistrictController extends Controller
{
    public function index(): View
    {
        $withMinerals = collect(HomeContent::minerals())
            ->flatMap(fn ($m) => array_map(fn ($d) => [$d, $m['name']], HomeContent::districtNames($m)))
            ->groupBy(0)->map(fn ($rows) => $rows->pluck(1)->all());

        return view('pages.districts.index', [
            'districts' => District::withCount('counties')->orderBy('name')->get(),
            'minerals' => $withMinerals,
        ]);
    }

    public function show(District $district): View
    {
        $district->load(['counties' => fn ($q) => $q->orderBy('name')->withCount('subCounties'), 'counties.subCounties' => fn ($q) => $q->orderBy('name')]);

        return view('pages.districts.show', [
            'district' => $district,
            'minerals' => HomeContent::mineralsIn($district->name),
            'listings' => array_values(array_filter(HomeContent::listings(), fn ($l) => $l['district'] === $district->name)),
            'experts' => array_values(array_filter(HomeContent::experts(), fn ($x) => $x['place'] === $district->name)),
        ]);
    }
}
