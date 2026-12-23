<?php

use App\Enums\Role;
use App\Livewire\Dashboard\News;
use App\Livewire\Dashboard\NewsSources;
use App\Models\AuditLog;
use App\Models\Mineral;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Support\News\NewsFeeds;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;

function newsItem(array $attributes = [], array $minerals = []): NewsItem
{
    $item = NewsItem::create($attributes + [
        'title' => 'Copper exploration licence granted near Kilembe',
        'summary' => 'The ministry granted a new exploration licence for copper near Kilembe, according to the report.',
        'country' => 'UG', 'source_name' => 'New Vision', 'source_url' => 'https://example.com/'.Str::slug($attributes['title'] ?? 'copper-licence'),
        'source_date' => today()->subDays(3),
    ]);
    $item->minerals()->sync(Mineral::whereIn('slug', $minerals)->pluck('id'));

    return $item;
}

it('lets analysts write a draft that shows on the site only once published (FR-123)', function () {
    $analyst = userWithRole(Role::Analyst);
    $copper = Mineral::where('slug', 'copper')->value('id');

    $page = Livewire::actingAs($analyst)->test(News::class)
        ->call('create')
        ->set('form.title', 'Copper exploration licence granted near Kilembe')
        ->set('form.summary', 'Too short.')
        ->set('form.source_url', 'not a link')
        ->set('form.discovery', true)
        ->call('save')->assertHasErrors(['form.summary' => 'min', 'form.source_name' => 'required', 'form.source_url' => 'url', 'form.claimed_by' => 'required_if_accepted'])
        ->set('form.summary', 'The ministry granted a new exploration licence for copper near Kilembe, according to the report.')
        ->set('form.source_name', 'New Vision')->set('form.source_url', 'https://example.com/copper-licence')
        ->set('form.claimed_by', 'Kilembe Mines Ltd')->set('form.minerals', [(string) $copper])
        ->call('save')->assertHasNoErrors();

    $item = NewsItem::sole();
    expect($item->isPublished())->toBeFalse()->and($item->created_by)->toBe($analyst->id)->and($item->claimed_by)->toBe('Kilembe Mines Ltd')
        ->and($item->minerals->pluck('slug')->all())->toBe(['copper']);
    $this->get('/news')->assertOk()->assertDontSee('Copper exploration licence');

    $page->call('publish')->assertHasNoErrors();
    expect($item->fresh())->published_by->toBe($analyst->id)->published_at->not->toBeNull()
        ->and(AuditLog::where('action', 'news.published')->count())->toBe(1);
    $this->get('/news')->assertSee('Copper exploration licence')->assertSee('Claim made by')->assertSee('Kilembe Mines Ltd')
        ->assertSee('Read it at New Vision')->assertSee('https://example.com/copper-licence');

    $page->call('unpublish');
    $this->get('/news')->assertDontSee('Copper exploration licence');

    $page->call('delete');
    expect(NewsItem::count())->toBe(0)->and(AuditLog::where('action', 'news.deleted')->count())->toBe(1);
});

it('filters published news by country and mineral', function () {
    newsItem(['published_at' => now()], ['copper']);
    newsItem(['title' => 'Gold export figures rise in Tanzania', 'country' => 'TZ', 'published_at' => now()], ['gold']);
    newsItem(['title' => 'Draft about tin in Rwanda', 'country' => 'RW']); // not published

    $this->get('/news')->assertOk()->assertSee('Copper exploration licence')->assertSee('Gold export figures')->assertDontSee('Draft about tin')
        ->assertDontSee('<option value="RW"', false);
    $this->get('/news?country=TZ')->assertSee('Gold export figures')->assertDontSee('Copper exploration licence');
    $this->get('/news?mineral=copper')->assertSee('Copper exploration licence')->assertDontSee('Gold export figures');
    Livewire::actingAs(userWithRole(Role::Analyst))->test(News::class)->call('create')
        ->set('form.source_url', 'https://example.com/copper-licence')->call('save')->assertHasErrors(['form.source_url' => 'unique']);
    $this->get('/news?country=XX&mineral=nonsense')->assertSee('Copper exploration licence')->assertSee('Gold export figures');
});

it('keeps publishing to people with news.publish, and the screen to people with news access', function () {
    $item = newsItem();

    Livewire::actingAs(userWithRole(Role::Staff))->test(News::class)->assertForbidden();
    $this->actingAs(userWithRole(Role::Client))->get('/dashboard/news')->assertForbidden();

    $writer = userWithRole(Role::Client);
    $writer->givePermissionTo('news.browse', 'news.view', 'news.update');
    Livewire::actingAs($writer)->test(News::class)->call('open', $item->id)
        ->assertDontSee('>Publish<', false)
        ->call('publish')->assertForbidden();
    expect($item->fresh()->isPublished())->toBeFalse();
});

function newsRss(): string
{
    $day = now()->subDay()->toRfc2822String();
    $old = now()->subDays(60)->toRfc2822String();

    return <<<XML
<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Feed</title>
<item><title>Copper output rises at Kilembe mine - Daily Monitor</title><link>https://example.test/kilembe?utm_source=rss&amp;id=7</link><pubDate>$day</pubDate>
<description>&lt;p&gt;Kilembe Mines reported higher copper output this quarter as the plant was repaired and new equipment arrived at the site.&lt;/p&gt;</description><source url="https://monitor.co.ug">Daily Monitor</source></item>
<item><title>Bank opens a new branch in Gulu</title><link>https://example.test/bank</link><pubDate>$day</pubDate><description>The branch serves customers in the north.</description></item>
<item><title>Old gold story</title><link>https://example.test/old</link><pubDate>$old</pubDate><description>Gold mining news.</description></item>
</channel></rss>
XML;
}

it('turns new, relevant articles from news sources into drafts that need our own summary (FR-123)', function () {
    Http::fake(['example.test/*' => Http::response(newsRss(), 200, ['Content-Type' => 'application/rss+xml'])]);
    NewsSource::query()->update(['active' => false]); // the shipped sources are not asked in tests
    $source = NewsSource::create(['name' => 'Test feed', 'feed_url' => 'https://example.test/feed', 'country' => 'UG']);

    expect(app(NewsFeeds::class)->run())->toBe([$source->id => 1]);
    $item = NewsItem::where('news_source_id', $source->id)->first();
    expect($item->title)->toBe('Copper output rises at Kilembe mine')->and($item->source_name)->toBe('Daily Monitor')
        ->and($item->source_url)->toBe('https://example.test/kilembe?id=7')->and($item->summary)->toBe('')
        ->and($item->isPublished())->toBeFalse()->and($item->minerals->pluck('slug')->all())->toBe(['copper']);

    // Not due again for fetch_hours; forced, it adds nothing twice.
    expect(app(NewsFeeds::class)->run())->toBe([])
        ->and(app(NewsFeeds::class)->run(force: true))->toBe([$source->id => 0]);

    $editor = userWithRole(Role::Admin);
    Livewire::actingAs($editor)->test(News::class)->assertSee('Imported: needs a summary')
        ->call('open', $item->id)->assertSee('The article says:')
        ->call('publish')->assertHasErrors('form.summary')
        ->set('form.summary', 'Kilembe Mines reported higher copper output this quarter as the plant was repaired and new equipment arrived.')
        ->call('publish')->assertHasErrors('form.summary')
        ->set('form.summary', 'Copper production at Kilembe went up after repairs to the processing plant, the company says.')
        ->call('publish')->assertHasNoErrors();
    expect($item->fresh()->isPublished())->toBeTrue();
});

it('lets news editors add, read and pause sources, and records a feed that fails', function () {
    Http::fake(['bad.test/*' => Http::response('<html>no</html>', 200)]);
    $editor = userWithRole(Role::Admin);
    Livewire::actingAs($editor)->test(NewsSources::class)
        ->call('add')->set('form.name', 'Bad feed')->set('form.feed_url', 'https://bad.test/feed')->call('save')->assertHasNoErrors();
    $source = NewsSource::where('name', 'Bad feed')->first();
    Livewire::actingAs($editor)->test(NewsSources::class)->call('fetch', $source->id)->assertSee('Failing');
    expect($source->fresh()->last_error)->toContain('RSS or Atom');
    expect(AuditLog::where('action', 'news.source_added')->exists())->toBeTrue();

    Livewire::actingAs(userWithRole(Role::Client))->test(NewsSources::class)->assertForbidden();
});
