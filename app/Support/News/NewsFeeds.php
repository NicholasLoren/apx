<?php

namespace App\Support\News;

use App\Models\Mineral;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Support\Auditor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * FR-123: reads each active news source's RSS or Atom feed and adds new, relevant
 * articles to the review queue as drafts. The feed's excerpt is kept aside for the
 * reviewer and never published: someone writes the summary and publishes it.
 */
class NewsFeeds
{
    /** Sources that answered when checked on 23 Dec 2026. Google News searches return many publishers' stories. */
    public const DEFAULTS = [
        ['name' => 'Google News: Uganda mining', 'feed_url' => 'https://news.google.com/rss/search?q=Uganda+mining+OR+minerals+OR+gold+OR+copper&hl=en-UG&gl=UG&ceid=UG:en', 'country' => 'UG', 'keywords' => '*', 'active' => true],
        ['name' => 'The Independent (Uganda)', 'feed_url' => 'https://www.independent.co.ug/feed/', 'country' => 'UG', 'keywords' => null, 'active' => true],
        ['name' => 'Google News: Tanzania mining', 'feed_url' => 'https://news.google.com/rss/search?q=Tanzania+mining+OR+minerals&hl=en-TZ&gl=TZ&ceid=TZ:en', 'country' => 'TZ', 'keywords' => '*', 'active' => false],
        ['name' => 'Google News: Kenya mining', 'feed_url' => 'https://news.google.com/rss/search?q=Kenya+mining+OR+minerals&hl=en-KE&gl=KE&ceid=KE:en', 'country' => 'KE', 'keywords' => '*', 'active' => false],
        ['name' => 'Google News: DR Congo mining', 'feed_url' => 'https://news.google.com/rss/search?q=Congo+mining+cobalt+OR+copper+OR+coltan&hl=en&gl=CD&ceid=CD:en', 'country' => 'CD', 'keywords' => '*', 'active' => false],
    ];

    public function __construct(private Auditor $auditor) {}

    public static function installDefaults(): void
    {
        foreach (self::DEFAULTS as $source) {
            NewsSource::firstOrCreate(['feed_url' => $source['feed_url']], $source);
        }
    }

    /** @return array<int, int|string> source id => items added, or the error */
    public function run(bool $force = false, ?int $only = null): array
    {
        $results = [];
        $sources = NewsSource::where('active', true)->when($only, fn ($q) => $q->whereKey($only))->get();
        foreach ($sources as $source) {
            $due = ! $source->last_fetched_at || $source->last_fetched_at->lte(now()->subHours((int) setting('news.fetch_hours')));
            if (! $force && ! $due) {
                continue;
            }
            try {
                $results[$source->id] = $this->fetch($source);
            } catch (\Throwable $e) {
                $source->forceFill(['last_fetched_at' => now(), 'last_error' => Str::limit($e->getMessage(), 480)])->save();
                $results[$source->id] = $source->last_error;
            }
        }

        return $results;
    }

    public function fetch(NewsSource $source): int
    {
        $response = Http::timeout(20)->withHeaders(['User-Agent' => config('app.name').' news reader', 'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml'])
            ->get($source->feed_url);
        if (! $response->successful()) {
            throw new \RuntimeException(__('The feed answered :status.', ['status' => $response->status()]));
        }
        $entries = $this->parse($response->body());
        $keywords = $source->keywordList();
        $oldest = now()->subDays((int) setting('news.max_age_days'))->startOfDay();
        $limit = (int) setting('news.max_per_fetch');
        $minerals = Cache::remember('news:minerals', 600, fn () => Mineral::get(['id', 'name'])->map(fn ($m) => ['id' => $m->id, 'name' => mb_strtolower($m->name)])->all());
        $added = 0;

        foreach ($entries as $e) {
            if ($added >= $limit) {
                break;
            }
            $text = mb_strtolower($e['title'].' '.$e['excerpt']);
            if ($keywords && ! collect($keywords)->contains(fn ($k) => preg_match('/\b'.preg_quote($k, '/').'/u', $text))) {
                continue;
            }
            if ($e['date'] && $e['date']->lt($oldest)) {
                continue;
            }
            $url = $this->cleanUrl($e['url']);
            if ($url === '' || NewsItem::where('source_url', $url)->exists()) {
                continue;
            }
            $item = NewsItem::create([
                'title' => Str::limit($e['title'], 160, ''), 'summary' => '', 'country' => $source->country,
                'source_name' => Str::limit($e['publisher'] ?: $source->name, 120, ''), 'source_url' => $url,
                'source_date' => ($e['date'] ?? now())->min(now()), 'news_source_id' => $source->id,
                'import_excerpt' => Str::limit($e['excerpt'], 1000) ?: null,
            ]);
            $ids = collect($minerals)->filter(fn ($m) => preg_match('/\b'.preg_quote($m['name'], '/').'\b/u', $text))->pluck('id');
            $item->minerals()->sync($ids);
            $added++;
        }

        $source->forceFill(['last_fetched_at' => now(), 'last_found' => $added, 'last_error' => null])->save();
        if ($added) {
            $this->auditor->record('news.imported', $source, ['items' => $added], system: true);
        }

        return $added;
    }

    /** @return list<array{title: string, url: string, excerpt: string, publisher: ?string, date: ?Carbon}> */
    public function parse(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($previous);
        if (! $doc) {
            throw new \RuntimeException(__('The address did not return an RSS or Atom feed.'));
        }

        $out = [];
        if (isset($doc->channel)) { // RSS 2.0
            foreach ($doc->channel->item as $i) {
                $title = $this->text((string) $i->title);
                $publisher = isset($i->source) ? $this->text((string) $i->source) : null;
                if ($publisher && str_ends_with($title, ' - '.$publisher)) {
                    $title = Str::beforeLast($title, ' - '.$publisher); // Google News adds the publisher to each title
                }
                $out[] = ['title' => $title, 'url' => trim((string) $i->link), 'excerpt' => $this->text((string) $i->description),
                    'publisher' => $publisher, 'date' => $this->date((string) $i->pubDate)];
            }
        } elseif ($doc->getName() === 'feed') { // Atom
            foreach ($doc->entry as $entry) {
                $link = '';
                foreach ($entry->link as $l) {
                    if (in_array((string) $l['rel'], ['', 'alternate'], true)) {
                        $link = (string) $l['href'];
                        break;
                    }
                }
                $out[] = ['title' => $this->text((string) $entry->title), 'url' => trim($link), 'excerpt' => $this->text((string) ($entry->summary ?: $entry->content)),
                    'publisher' => null, 'date' => $this->date((string) ($entry->published ?: $entry->updated))];
            }
        } else {
            throw new \RuntimeException(__('The address did not return an RSS or Atom feed.'));
        }

        return array_values(array_filter($out, fn ($e) => $e['title'] !== '' && str_starts_with($e['url'], 'http')));
    }

    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function date(string $value): ?Carbon
    {
        try {
            return $value === '' ? null : Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Drops tracking parameters, so the same article is not queued twice. */
    private function cleanUrl(string $url): string
    {
        $parts = parse_url($url);
        if (! $parts || empty($parts['host'])) {
            return '';
        }
        parse_str($parts['query'] ?? '', $query);
        $query = array_filter($query, fn ($k) => ! str_starts_with((string) $k, 'utm_'), ARRAY_FILTER_USE_KEY);

        return Str::limit(($parts['scheme'] ?? 'https').'://'.$parts['host'].($parts['path'] ?? '').($query ? '?'.http_build_query($query) : ''), 500, '');
    }
}
