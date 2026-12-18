<?php

use App\Livewire\Consultations\RequestForm;
use App\Models\District;
use App\Support\HomeContent;
use Database\Seeders\MineralsSeeder;

it('renders the home page server-side with SEO tags', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.url('/').'"', false)
        ->assertSee("Uganda's minerals, priced, mapped and traded in the open.", false);
});

it('marks non-production pages noindex', function () {
    $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('lets search engines index production pages', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/')->assertDontSee('noindex', false);
});

it('treats an empty APP_INDEXABLE, as in .env.example, as unset', function () {
    $read = fn (?string $value) => (function () use ($value) {
        $value === null ? putenv('APP_INDEXABLE') : putenv("APP_INDEXABLE=$value");
        $_ENV['APP_INDEXABLE'] = $_SERVER['APP_INDEXABLE'] = $value;
        if ($value === null) {
            unset($_ENV['APP_INDEXABLE'], $_SERVER['APP_INDEXABLE']);
        }

        return (require base_path('config/app.php'))['indexable'];
    })();

    try {
        expect($read(''))->toBeNull()->and($read(null))->toBeNull()
            ->and($read('true'))->toBeTrue()->and($read('false'))->toBeFalse();
    } finally {
        $read(null);
    }
});

it('answers the health check', function () {
    $this->get('/up')->assertOk();
});

it('renders every home page section server-side', function () {
    foreach (['Kasese', 'Kotido', 'Bushenyi', 'Mbarara'] as $name) {
        District::create(['slug' => Str::slug($name), 'name' => $name]);
    }
    app(MineralsSeeder::class)->run(); // FR-22: districts are links, listed by name

    $this->get('/')
        ->assertOk()
        ->assertSee('Sample prices, not live')
        ->assertSee('Mineral atlas')
        ->assertSee('Bushenyi, Kasese, Kotido, Mbarara')
        ->assertSee('Latest in the marketplace')
        ->assertSee('Book a consultation')
        ->assertSee('Verified experts')
        ->assertSee('Specimen catalogue')
        ->assertSee('Photo credits')
        ->assertSeeLivewire(RequestForm::class);
});

it('credits every specimen photo it shows', function () {
    $html = $this->get('/')->getContent();

    foreach (HomeContent::photos() as $name => $photo) {
        if (str_contains($html, "images/specimens/{$name}.webp")) {
            expect($html)->toContain(e($photo['license']));
        }
    }
});

it('lazy-loads images below the fold and keeps the hero image eager', function () {
    $html = $this->get('/')->getContent();

    expect($html)
        ->toContain('fetchpriority="high"')
        ->toContain('loading="lazy"')
        ->toContain('data-src="');
});

it('can be made indexable outside production for SEO audits', function () {
    config(['app.indexable' => true]);

    $this->get('/')->assertDontSee('noindex', false);
});

it('keeps pages marked noindex out of the index even when indexable', function () {
    config(['app.indexable' => true]);

    $this->get('/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});
