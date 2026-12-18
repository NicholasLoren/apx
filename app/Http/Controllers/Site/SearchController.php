<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Search\SiteSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /search (FR-02, FR-131): one results page across the site, with type filters in the URL. */
class SearchController extends Controller
{
    public function __invoke(Request $request, SiteSearch $search): View
    {
        $type = array_key_exists((string) $request->query('type'), SiteSearch::TYPES) ? (string) $request->query('type') : null;
        $q = (string) $request->query('q', '');

        return view('pages.search', ['result' => $search->search($q, $type), 'type' => $type, 'all' => $type ? $search->search($q) : null]);
    }
}
