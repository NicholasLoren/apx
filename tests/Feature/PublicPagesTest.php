<?php

it('renders the home page server-side with SEO tags', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.url('/').'"', false)
        ->assertSee('Every mineral, market and expert.');
});

it('marks non-production pages noindex', function () {
    $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('lets search engines index production pages', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/')->assertDontSee('noindex', false);
});

it('answers the health check', function () {
    $this->get('/up')->assertOk();
});
