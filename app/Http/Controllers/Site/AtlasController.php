<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\LocalPrice;
use App\Support\HomeContent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Atlas (FR-20, FR-21) and prices (FR-31), on sample content until P2. */
class AtlasController extends Controller
{
    public function index(Request $request): View
    {
        $groups = HomeContent::mineralGroups();

        return view('pages.atlas.index', [
            'minerals' => HomeContent::minerals(),
            'groups' => $groups,
            'group' => array_key_exists($request->query('group'), $groups) ? $request->query('group') : 'all',
        ]);
    }

    public function show(string $slug): View
    {
        $mineral = HomeContent::mineral($slug) ?? abort(404);
        $names = HomeContent::districtNames($mineral);

        return view('pages.atlas.show', [
            'mineral' => $mineral,
            'districts' => District::whereIn('name', $names)->get(['slug', 'name'])->keyBy('name'),
            'districtNames' => $names,
            'listings' => array_values(array_filter(HomeContent::listings(), fn ($l) => $l['mineral'] === $slug)),
            'localPrices' => $this->localPrices($slug),
            'experts' => array_values(array_filter(HomeContent::experts(), fn ($x) => in_array($slug, $x['minerals'], true))),
        ]);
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
