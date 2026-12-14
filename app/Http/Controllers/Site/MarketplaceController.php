<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\HomeContent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Marketplace browse and listing pages (FR-40, FR-45), on sample listings until P3. */
class MarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $types = HomeContent::listingTypes();

        return view('pages.marketplace.index', [
            'listings' => HomeContent::listings(),
            'types' => $types,
            'type' => array_key_exists($request->query('type'), $types) ? $request->query('type') : 'all',
        ]);
    }

    public function show(string $slug): View
    {
        $listing = HomeContent::listing($slug) ?? abort(404);

        return view('pages.marketplace.show', [
            'listing' => $listing,
            'mineral' => HomeContent::mineral($listing['mineral']),
            'related' => array_values(array_filter(HomeContent::listings(), fn ($l) => $l['slug'] !== $slug && $l['type'] === $listing['type'])),
        ]);
    }
}
