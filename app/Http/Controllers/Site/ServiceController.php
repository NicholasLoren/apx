<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\HomeContent;
use Illuminate\View\View;

/** Services catalogue (FR-10, FR-11), from sample content until P1's services tables. */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('pages.services.index', ['services' => HomeContent::services()]);
    }

    public function show(string $slug): View
    {
        return view('pages.services.show', [
            'service' => HomeContent::service($slug) ?? abort(404),
            'others' => array_values(array_filter(HomeContent::services(), fn ($s) => $s['slug'] !== $slug)),
        ]);
    }
}
