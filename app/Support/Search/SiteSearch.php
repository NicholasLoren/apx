<?php

namespace App\Support\Search;

use App\Models\District;
use App\Models\Listing;
use App\Models\Mineral;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Service;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Site search (FR-131, FR-02) across minerals, services, listings, experts,
 * districts and Help. Plain SQL matching, so it runs on MySQL and SQLite
 * alike; trade names map to minerals ("coltan", "wolfram"), and a word close
 * to a known name is corrected ("casiterite" → "cassiterite"). With Meilisearch
 * set in Settings → Search (T-22) it answers instead, on the same results page,
 * and this is the fallback.
 */
class SiteSearch
{
    #[Translatable]
    public const TYPES = ['minerals' => 'Minerals', 'services' => 'Services', 'listings' => 'Marketplace', 'experts' => 'Experts', 'districts' => 'Districts', 'help' => 'Help'];

    /** Trade and common names people search for, and the mineral they mean (by slug). */
    public const ALIASES = [
        'coltan' => 'columbite-tantalite', 'tantalite' => 'columbite-tantalite', 'columbite' => 'columbite-tantalite', 'tantalum' => 'columbite-tantalite', 'niobium' => 'columbite-tantalite',
        'wolfram' => 'tungsten', 'wolframite' => 'tungsten', 'scheelite' => 'tungsten',
        'cassiterite' => 'tin', 'casseterite' => 'tin',
        'haematite' => 'iron-ore', 'hematite' => 'iron-ore', 'magnetite' => 'iron-ore', 'iron' => 'iron-ore',
        'ree' => 'rare-earths', 'rare earth' => 'rare-earths', 'rare earth elements' => 'rare-earths',
        'spodumene' => 'lithium', 'lepidolite' => 'lithium', 'beryl' => 'beryllium', 'phosphate' => 'phosphates', 'limestone' => 'marble',
    ];

    /**
     * @return array{query: string, corrected: ?string, groups: array<string, list<array{title: string, url: string, meta: ?string, type: string}>>, total: int}
     */
    public function search(string $query, ?string $type = null, int $perType = 8): array
    {
        $query = trim(Str::limit(preg_replace('/\s+/', ' ', $query), 100, ''));
        if (mb_strlen($query) < 2) {
            return ['query' => $query, 'corrected' => null, 'groups' => [], 'total' => 0];
        }
        $corrected = $this->correct($query);
        $terms = array_values(array_unique(array_filter([$query, $corrected])));
        $mineralSlugs = $this->aliasSlugs($terms);

        // T-22: Meilisearch answers when it is set up; if it fails, the database search below does.
        if (Meilisearch::on()) {
            $types = $type ? [$type] : array_keys(self::TYPES);
            $groups = app(Meilisearch::class)->search($query, $types, $type ? 50 : $perType, (bool) auth()->user()?->isTeamMember());
            if ($groups !== null) {
                return ['query' => $query, 'corrected' => null, 'groups' => $groups, 'total' => array_sum(array_map('count', $groups))];
            }
        }

        $groups = [];
        foreach (array_keys(self::TYPES) as $key) {
            if ($type && $type !== $key) {
                continue;
            }
            $rows = $this->{$key}($terms, $mineralSlugs, $type ? 50 : $perType);
            if ($rows) {
                $groups[$key] = $rows;
            }
        }

        return ['query' => $query, 'corrected' => $corrected, 'groups' => $groups, 'total' => array_sum(array_map('count', $groups))];
    }

    /** Applies "every word appears in one of the columns" for each term, OR-ed together. */
    private function match(Builder $q, array $terms, array $columns): Builder
    {
        return $q->where(function ($q) use ($terms, $columns) {
            foreach ($terms as $term) {
                $q->orWhere(function ($q) use ($term, $columns) {
                    foreach (array_filter(explode(' ', $term), fn ($w) => mb_strlen($w) > 1) as $word) {
                        // "!" escapes LIKE wildcards the same way on MySQL and SQLite.
                        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($word)).'%';
                        $q->where(fn ($q) => collect($columns)->each(fn ($c) => $q->orWhereRaw("lower($c) like ? escape '!'", [$like])));
                    }
                });
            }
        });
    }

    private function minerals(array $terms, array $slugs, int $limit): array
    {
        return $this->match(Mineral::query()->where('published', true), $terms, ['name', 'slug', 'formula', 'summary'])
            ->when($slugs, fn ($q) => $q->orWhere(fn ($q) => $q->where('published', true)->whereIn('slug', $slugs)))
            ->orderBy('sort')->limit($limit)->get(['slug', 'name', 'formula', 'summary'])
            ->map(fn (Mineral $m) => ['type' => 'minerals', 'title' => $m->name, 'url' => route('atlas.show', $m->slug), 'meta' => Str::limit((string) ($m->summary ?: $m->formula), 140)])->all();
    }

    private function services(array $terms, array $slugs, int $limit): array
    {
        return $this->match(Service::query()->published(), $terms, ['title', 'summary', 'body'])
            ->orderBy('sort')->limit($limit)->get(['slug', 'title', 'summary'])
            ->map(fn (Service $s) => ['type' => 'services', 'title' => $s->title, 'url' => route('services.show', $s->slug), 'meta' => Str::limit((string) $s->summary, 140)])->all();
    }

    private function listings(array $terms, array $slugs, int $limit): array
    {
        return $this->match(Listing::query()->published(), $terms, ['title', 'body'])
            ->when($slugs, fn ($q) => $q->orWhere(fn ($q) => $q->published()->whereHas('minerals', fn ($q) => $q->whereIn('slug', $slugs))))
            ->with('district:id,name')->latest('published_at')->limit($limit)->get()
            ->map(fn (Listing $l) => ['type' => 'listings', 'title' => $l->title, 'url' => route('marketplace.show', $l->slug), 'meta' => $l->district?->name])->all();
    }

    private function experts(array $terms, array $slugs, int $limit): array
    {
        return $this->match(Profile::query()->published(), $terms, ['name', 'title', 'headline', 'bio'])
            ->when($slugs, fn ($q) => $q->orWhere(fn ($q) => $q->published()->whereHas('minerals', fn ($q) => $q->whereIn('slug', $slugs))))
            ->latest('published_at')->limit($limit)->get()
            ->map(fn (Profile $p) => ['type' => 'experts', 'title' => $p->name, 'url' => route('experts.show', $p), 'meta' => $p->headline ?: $p->title])->all();
    }

    private function districts(array $terms, array $slugs, int $limit): array
    {
        return $this->match(District::query(), $terms, ['name'])->orderBy('name')->limit($limit)->get(['slug', 'name', 'region'])
            ->map(fn (District $d) => ['type' => 'districts', 'title' => $d->name, 'url' => route('districts.show', $d), 'meta' => $d->region?->label()])->all();
    }

    private function help(array $terms, array $slugs, int $limit): array
    {
        return $this->match(Page::query()->published()->visibleTo(auth()->user())->where('kind', 'help'), $terms, ['title', 'summary', 'body'])
            ->orderBy('sort')->limit($limit)->get()
            ->map(fn (Page $p) => ['type' => 'help', 'title' => $p->title, 'url' => $p->url(), 'meta' => Str::limit((string) $p->summary, 140)])->all();
    }

    private function aliasSlugs(array $terms): array
    {
        $slugs = [];
        foreach ($terms as $term) {
            $t = mb_strtolower($term);
            foreach (self::ALIASES as $alias => $slug) {
                if ($t === $alias || str_contains($t, $alias)) {
                    $slugs[] = $slug;
                }
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * A one-word query a typo away from a known name or trade name is corrected.
     * Distance allowed grows with the word: 1 up to 6 letters, 2 beyond.
     */
    private function correct(string $query): ?string
    {
        $q = mb_strtolower($query);
        if (str_contains($q, ' ') || mb_strlen($q) < 4) {
            return null;
        }
        $vocabulary = Cache::remember('apx.search.vocabulary', 3600, fn () => array_values(array_unique(array_merge(
            array_keys(self::ALIASES),
            Mineral::pluck('name')->flatMap(fn ($n) => preg_split('/[^a-z]+/', mb_strtolower($n)))->filter(fn ($w) => mb_strlen($w) >= 4)->all(),
            District::pluck('name')->map(fn ($n) => mb_strtolower($n))->all(),
        ))));
        if (in_array($q, $vocabulary, true)) {
            return null;
        }
        $best = null;
        $bestDistance = mb_strlen($q) <= 6 ? 1 : 2;
        foreach ($vocabulary as $word) {
            if (abs(strlen($word) - strlen($q)) > $bestDistance) {
                continue;
            }
            $d = levenshtein($q, $word);
            if ($d > 0 && $d <= $bestDistance) {
                [$best, $bestDistance] = [$word, $d];
            }
        }

        return $best;
    }
}
