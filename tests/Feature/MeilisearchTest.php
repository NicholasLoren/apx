<?php

use App\Models\Mineral;
use App\Models\Page;
use App\Support\Search\Meilisearch;
use App\Support\Search\SiteSearch;
use App\Support\Settings\Settings;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\PagesSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** T-22: Meilisearch, when an admin sets it up; the database search otherwise and as the fallback. */
function meiliOn(): void
{
    app(Settings::class)->save(['search.engine' => 'meilisearch', 'search.host' => 'http://meili.test:7700', 'search.key' => 'masterKey']);
}

it('sends only public records, with team guides and switched-off features marked', function () {
    app(MineralsSeeder::class)->run();
    app(PagesSeeder::class)->run();
    Http::fake(['meili.test:7700/*' => Http::response(['taskUid' => 1], 202)]);
    meiliOn();

    $count = app(Meilisearch::class)->sync();
    $docs = collect(app(Meilisearch::class)->documents());
    expect($count)->toBe($docs->count())
        ->and($docs->where('type', 'minerals')->pluck('title'))->toContain('Copper')
        ->and($docs->firstWhere('uid', 'help-'.Page::where('slug', 'team-settings')->value('id'))['team'])->toBeTrue()
        ->and($docs->firstWhere('uid', 'help-'.Page::where('slug', 'fees-and-commission')->value('id'))['feature'])->toBe('commission.enabled');

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/indexes/apx_site/settings') && $r['synonyms']['coltan'] === ['columbite-tantalite']
        && $r->hasHeader('Authorization', 'Bearer masterKey'));
    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/indexes/apx_site/documents'));
    expect(Cache::get('search:synced_at'))->not->toBeNull();
});

it('answers from Meilisearch, hiding team guides and switched-off features from the public', function () {
    meiliOn();
    Http::fake(['meili.test:7700/multi-search' => Http::response(['results' => [
        ['hits' => [['title' => 'Tin', 'url' => 'http://localhost/atlas/tin', 'meta' => 'Cassiterite']]],
        ['hits' => []],
    ]])]);

    $result = app(SiteSearch::class)->search('casiterite', 'minerals');
    expect($result['groups']['minerals'][0]['title'])->toBe('Tin')->and($result['total'])->toBe(1);
    Http::assertSent(function (Request $r) {
        $filter = $r['queries'][0]['filter'];

        return $r['queries'][0]['q'] === 'casiterite' && in_array('type = "minerals"', $filter, true) && in_array('team = false', $filter, true)
            && collect($filter)->contains(fn ($f) => str_contains($f, 'feature NOT IN') && str_contains($f, '"commission.enabled"'));
    });
});

it('falls back to the database search when Meilisearch fails, and marks it down for a while', function () {
    app(MineralsSeeder::class)->run();
    meiliOn();
    Http::fake(['meili.test:7700/*' => Http::response('down', 503)]);

    $result = app(SiteSearch::class)->search('copper', 'minerals');
    expect(collect($result['groups']['minerals'] ?? [])->pluck('title'))->toContain('Copper')->and(Cache::has('search:down'))->toBeTrue();
});

it('rebuilds the index when something changed, and not otherwise', function () {
    app(MineralsSeeder::class)->run();
    Http::fake(['meili.test:7700/*' => Http::response(['taskUid' => 1], 202)]);
    meiliOn();
    $this->artisan('apx:search:sync')->expectsOutputToContain('Sent')->assertSuccessful();
    Http::fake(['meili.test:7700/*' => Http::response(['taskUid' => 2], 202)]);
    $this->artisan('apx:search:sync')->doesntExpectOutputToContain('Sent')->assertSuccessful();

    Mineral::where('slug', 'copper')->first()->update(['summary' => 'Updated copper summary for the search test.']);
    expect(Cache::get('search:dirty'))->toBeTrue();
    $this->artisan('apx:search:sync')->expectsOutputToContain('Sent')->assertSuccessful();
});
