<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\View\View;

/** CMS pages (FR-122): About, the standards statement (FR-04), legal notices and the Help Center (FR-03). */
class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about', ['page' => $this->live('about')]);
    }

    public function page(string $slug): View
    {
        return view('pages.cms', ['page' => $this->live($slug)]);
    }

    public function legal(string $slug): View
    {
        return view('pages.legal.show', ['page' => $this->live($slug)]);
    }

    public function help(): View
    {
        return view('pages.help.index', [
            'sections' => Page::published()->visibleTo(auth()->user())->where('kind', 'help')->orderBy('sort')->orderBy('title')->get(['slug', 'title', 'summary', 'section'])
                ->groupBy('section')
                ->sortBy(fn ($pages, $section) => array_search($section, array_keys(Page::SECTIONS), true)),
        ]);
    }

    public function article(string $slug): View
    {
        $page = Page::published()->visibleTo(auth()->user())->where('kind', 'help')->where('slug', $slug)->firstOrFail();

        return view('pages.help.show', [
            'page' => $page,
            'related' => Page::published()->visibleTo(auth()->user())->where('kind', 'help')->where('section', $page->section)->whereKeyNot($page->id)
                ->orderBy('sort')->orderBy('title')->get(['slug', 'title']),
        ]);
    }

    private function live(string $slug): Page
    {
        return Page::published()->where('kind', '!=', 'help')->where('slug', $slug)->firstOrFail();
    }
}
