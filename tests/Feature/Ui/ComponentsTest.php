<?php

use Illuminate\Support\Facades\Blade;

it('renders a button, or a link when given href', function () {
    expect(Blade::render('<x-ui.button>Go</x-ui.button>'))
        ->toContain('<button type="button"')
        ->toContain('bg-primary');

    expect(Blade::render('<x-ui.button href="/atlas" variant="outline">Atlas</x-ui.button>'))
        ->toContain('<a href="/atlas"')
        ->toContain('border-input');
});

it('disables buttons and link buttons accessibly', function () {
    expect(Blade::render('<x-ui.button disabled>No</x-ui.button>'))->toContain('disabled');

    expect(Blade::render('<x-ui.button href="/x" disabled>No</x-ui.button>'))
        ->toContain('aria-disabled="true"')
        ->not->toContain('href="/x"');
});

it('keeps caller classes and forwards Livewire attributes', function () {
    $html = Blade::render('<x-ui.input wire:model.live.blur="email" class="w-64" />');

    expect($html)->toContain('wire:model.live.blur="email"')->toContain('w-64');
});

it('rejects unknown variants', function () {
    Blade::render('<x-ui.button variant="sparkly">x</x-ui.button>');
})->throws(Exception::class);

it('wires a field label, hint and error to the control', function () {
    $html = Blade::render(
        '<x-ui.field label="Email" for="email" hint="Work address" error="Required"><x-ui.input id="email" invalid /></x-ui.field>'
    );

    expect($html)
        ->toMatch('/<label\s+for="email"/')
        ->toContain('id="email-hint"')
        ->toContain('id="email-error"')
        ->toContain('role="alert"')
        ->toContain('aria-invalid="true"');
});

it('hides decorative icons and names meaningful ones', function () {
    expect(Blade::render('<x-ui.icon name="search" />'))->toContain('aria-hidden="true"');
    expect(Blade::render('<x-ui.icon name="search" label="Search" />'))->toContain('aria-label="Search"');
});

it('uses an alert role for danger alerts only', function () {
    expect(Blade::render('<x-ui.alert variant="danger">x</x-ui.alert>'))->toContain('role="alert"');
    expect(Blade::render('<x-ui.alert>x</x-ui.alert>'))->toContain('role="status"');
});
