<?php

use App\Enums\Role;
use App\Livewire\Dashboard\News;
use App\Models\AuditLog;
use App\Models\Mineral;
use App\Models\NewsItem;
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
