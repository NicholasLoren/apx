<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Mineral;
use App\Models\NewsItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mineral news (FR-123): published items only, newest first, filtered by
 * country and mineral. Each links out to its source; we show our summary.
 */
class NewsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $country = array_key_exists($c = (string) $request->query('country'), NewsItem::COUNTRIES) ? $c : '';
        $minerals = Mineral::where('published', true)->whereHas('news', fn ($q) => $q->published())->orderBy('sort')->orderBy('name')->pluck('name', 'slug');
        $mineral = $minerals->has($m = (string) $request->query('mineral')) ? $m : '';

        $items = NewsItem::published()
            ->when($country, fn ($q) => $q->where('country', $country))
            ->when($mineral, fn ($q) => $q->whereHas('minerals', fn ($q) => $q->where('slug', $mineral)))
            ->with(['minerals' => fn ($q) => $q->where('published', true)->select('minerals.id', 'slug', 'name')])
            ->orderByDesc('source_date')->orderByDesc('published_at')
            ->paginate(NewsItem::PER_PAGE)->withQueryString();

        return view('pages.news', [
            'items' => $items,
            'countries' => collect(NewsItem::COUNTRIES)->only(NewsItem::published()->distinct()->pluck('country'))->all(),
            'minerals' => $minerals->all(),
            'country' => $country,
            'mineral' => $mineral,
        ]);
    }
}
