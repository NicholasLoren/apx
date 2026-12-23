<?php

namespace App\Support\Search;

use App\Models\District;
use App\Models\Listing;
use App\Models\Mineral;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Service;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * T-22: Meilisearch as the search engine, when an admin sets one in Settings → Search.
 * One index holds every public record as a document with its type; trade names are
 * synonyms; typos are handled by Meilisearch. The database search stays the fallback:
 * if Meilisearch does not answer, the site searches as before.
 */
class Meilisearch
{
    public static function on(): bool
    {
        return setting('search.engine') === 'meilisearch' && filled(setting('search.host'));
    }

    public function index(): string
    {
        return (setting('search.prefix') ?: 'apx_').'site';
    }

    /** Marks the index as out of date; the scheduler rebuilds it within minutes. */
    public static function touch(): void
    {
        if (self::on()) {
            Cache::forever('search:dirty', true);
        }
    }

    /** @return array{ok: bool, message: string} */
    public function test(): array
    {
        try {
            $health = $this->http()->get('/health')->throw()->json('status');
            $version = $this->http()->get('/version')->throw()->json('pkgVersion');

            return ['ok' => $health === 'available', 'message' => __('Meilisearch :version answered: :status.', ['version' => $version, 'status' => $health])];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => __('Meilisearch did not answer: :error', ['error' => Str::limit($e->getMessage(), 300)])];
        }
    }

    /** Rebuilds the index from the database. @return int documents sent */
    public function sync(): int
    {
        $index = $this->index();
        $this->http()->post('/indexes', ['uid' => $index, 'primaryKey' => 'uid']); // already there is fine
        $this->http()->patch("/indexes/$index/settings", [
            'searchableAttributes' => ['title', 'meta', 'body'],
            'filterableAttributes' => ['type', 'team', 'feature'],
            'sortableAttributes' => ['rank'],
            'synonyms' => $this->synonyms(),
        ])->throw();
        $this->http()->delete("/indexes/$index/documents")->throw();
        $documents = $this->documents();
        foreach (array_chunk($documents, 500) as $chunk) {
            $this->http()->post("/indexes/$index/documents", $chunk)->throw();
        }
        Cache::forget('search:dirty');
        Cache::forever('search:synced_at', now()->toIso8601String());

        return count($documents);
    }

    /**
     * Runs one query per type in a single request. Null when Meilisearch fails, so the caller falls back.
     *
     * @param  list<string>  $types
     * @return array<string, list<array{title: string, url: string, meta: ?string, type: string}>>|null
     */
    public function search(string $query, array $types, int $limit, bool $team): ?array
    {
        if (Cache::has('search:down')) {
            return null;
        }
        $filters = [];
        if (! $team) {
            $filters[] = 'team = false';
            $off = array_values(array_unique(array_filter(Page::FEATURE_ARTICLES, fn ($key) => ! setting($key))));
            if ($off) {
                $filters[] = 'feature NOT IN ['.implode(', ', array_map(fn ($k) => '"'.$k.'"', $off)).']';
            }
        }
        $queries = array_map(fn ($type) => ['indexUid' => $this->index(), 'q' => $query, 'limit' => $limit,
            'filter' => array_merge(['type = "'.$type.'"'], $filters)], $types);
        try {
            $results = $this->http()->timeout(3)->post('/multi-search', ['queries' => $queries])->throw()->json('results');
        } catch (\Throwable $e) {
            Log::warning('Meilisearch failed; searching the database instead.', ['error' => $e->getMessage()]);
            Cache::put('search:down', true, now()->addMinutes(5));

            return null;
        }
        $groups = [];
        foreach ($results as $i => $result) {
            $hits = array_map(fn ($h) => ['type' => $types[$i], 'title' => $h['title'], 'url' => $h['url'], 'meta' => $h['meta'] ?? null], $result['hits'] ?? []);
            if ($hits) {
                $groups[$types[$i]] = $hits;
            }
        }

        return $groups;
    }

    /** @return list<array<string, mixed>> */
    public function documents(): array
    {
        $docs = [];
        $add = function (string $type, $id, string $title, string $url, ?string $meta, string $body, int $rank = 0, bool $team = false, ?string $feature = null) use (&$docs) {
            $docs[] = ['uid' => $type.'-'.$id, 'type' => $type, 'title' => $title, 'url' => $url, 'meta' => $meta,
                'body' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($body))), 6000, ''), 'rank' => $rank, 'team' => $team, 'feature' => $feature];
        };
        Mineral::where('published', true)->get()->each(fn (Mineral $m) => $add('minerals', $m->id, $m->name, route('atlas.show', $m->slug),
            Str::limit((string) ($m->summary ?: $m->formula), 140), $m->formula.' '.$m->summary, (int) $m->sort));
        Service::query()->published()->get()->each(fn (Service $s) => $add('services', $s->id, $s->title, route('services.show', $s->slug),
            Str::limit((string) $s->summary, 140), $s->summary.' '.$s->body, (int) $s->sort));
        Listing::query()->published()->with('district:id,name', 'minerals:id,name')->get()->each(fn (Listing $l) => $add('listings', $l->id, $l->title,
            route('marketplace.show', $l->slug), $l->district?->name, $l->body.' '.$l->minerals->pluck('name')->join(' ')));
        Profile::query()->published()->with('minerals:id,name')->get()->each(fn (Profile $p) => $add('experts', $p->id, $p->name, route('experts.show', $p),
            $p->headline ?: $p->title, $p->title.' '.$p->bio.' '.$p->minerals->pluck('name')->join(' ')));
        District::query()->get()->each(fn (District $d) => $add('districts', $d->id, $d->name, route('districts.show', $d), $d->region?->label(), ''));
        Page::query()->published()->where('kind', 'help')->get()->each(fn (Page $p) => $add('help', $p->id, $p->title, $p->url(),
            Str::limit((string) $p->summary, 140), $p->summary.' '.$p->body, (int) $p->sort, in_array($p->section, Page::TEAM_SECTIONS, true), Page::FEATURE_ARTICLES[$p->slug] ?? null));

        return $docs;
    }

    /** Trade names find the mineral: "coltan" finds Columbite-tantalite, both ways. */
    private function synonyms(): array
    {
        $names = Mineral::pluck('name', 'slug');
        $synonyms = [];
        foreach (SiteSearch::ALIASES as $alias => $slug) {
            if ($name = $names[$slug] ?? null) {
                $synonyms[$alias][] = mb_strtolower($name);
                $synonyms[mb_strtolower($name)][] = $alias;
            }
        }

        return array_map(fn ($v) => array_values(array_unique($v)), $synonyms);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) setting('search.host'), '/'))->timeout(15)->acceptJson()->asJson()
            ->when(filled(setting('search.key')), fn ($h) => $h->withToken((string) setting('search.key')));
    }
}
