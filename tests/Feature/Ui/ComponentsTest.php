<?php

use App\Livewire\Styleguide\DataDemo;
use Illuminate\Support\Facades\Blade;

it('renders a button, or a link when given href', function () {
    expect(Blade::render('<x-ui.button>Go</x-ui.button>'))
        ->toContain('<button type="button"')
        ->toContain('bg-primary');

    expect(Blade::render('<x-ui.button href="/atlas" variant="default">Atlas</x-ui.button>'))
        ->toContain('<a href="/atlas"')
        ->toContain('bg-card');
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

it('adds the ping ring to calls to action', function () {
    expect(Blade::render('<x-ui.button ping>Book</x-ui.button>'))->toContain('apx-ping');
    expect(Blade::render('<x-ui.button>Book</x-ui.button>'))->not->toContain('apx-ping');
});

it('renders price changes with text, not colour alone', function () {
    expect(Blade::render('<x-apx.change :value="0.6" />'))->toContain('text-up')->toContain('up')->toContain('0.6%');
    expect(Blade::render('<x-apx.change :value="-1.2" />'))->toContain('text-down')->toContain('down');
});

it('renders accessible tabs bound to an Alpine variable', function () {
    $html = Blade::render(
        '<x-ui.tabs model="group" label="Groups" controls="rows" :items="[\'all\' => \'All\', \'metals\' => \'Metals\']" :counts="[\'all\' => 9]" />'
    );

    expect($html)
        ->toContain('role="tablist" aria-label="Groups"')
        ->toContain('id="rows-tab-all"')
        ->toContain('aria-controls="rows"')
        ->toContain('@click="group = \'metals\'"')
        ->toMatch('/id="rows-tab-all".*?aria-selected="true"/s')
        ->toMatch('/id="rows-tab-metals".*?aria-selected="false"/s')
        ->toContain('>9</span>');
});

it('renders the data components on the styleguide', function () {
    $this->get('/styleguide')->assertOk()
        ->assertSee('Kilembe copper tailings')->assertSee('aria-sort="ascending"', false)->assertSee('Actions for Wolframite concentrate');
});

it('sorts and searches the data demo', function () {
    Livewire\Livewire::test(DataDemo::class)
        ->call('sortBy', 'tonnes')->assertSeeInOrder(['Wolframite', 'Cassiterite', 'Vermiculite', 'Kilembe'])
        ->set('search', 'kisoro')->assertSee('Wolframite')->assertDontSee('Kilembe')
        ->call('sortBy', 'password')->assertStatus(422);
});
