<?php

use App\Support\Strings\BladeText;
use App\Support\Strings\Catalogue;
use App\Support\Strings\ScriptText;
use Illuminate\Support\Facades\File;

it('keeps every view translatable: no interface text outside __() (NFR-09)', function () {
    $untranslated = [];
    foreach (File::allFiles(resource_path('views')) as $file) {
        if (str_contains($file->getPathname(), 'styleguide')) {
            continue; // the component catalogue for developers
        }
        foreach (BladeText::untranslated($file->getContents()) as $text) {
            $untranslated[] = $file->getRelativePathname().': '.mb_substr($text, 0, 100);
        }
    }

    expect($untranslated)->toBe([], "Wrap these in __() so they can be translated:\n".implode("\n", $untranslated));
});

it('finds text between tags and in text attributes, and leaves code alone', function () {
    $found = BladeText::untranslated(<<<'BLADE'
        <p class="text-sm">Plain words</p>
        <x-ui.field label="A label" for="x" :hint="__('Fine')">{{ __('Fine too') }}</x-ui.field>
        <input placeholder="Search {{ $where }}" aria-label="{{ __('Search') }}">
        @if ($a > 1) {{ $count }} @endif
        <code>php artisan apx:strings</code>
        <script>const x = 'not text';</script>
        {{-- a comment --}}
        <button @disabled($rows->onFirstPage()) title="{{ $t }}">{{ __('Previous') }}</button>
        BLADE);

    expect($found)->toBe(['Plain words', 'label="A label"', 'placeholder="Search {{ $where }}"']);
});

it('lists the strings and writes a fake language that marks every one', function () {
    $keys = Catalogue::keys();
    expect($keys)->toContain('Request consultation')->toContain('Actions for :title')
        ->toContain('Waiting for payment')     // a label in a #[Translatable] constant (Invoice::STATUSES)
        ->toContain('Particle size distribution')  // nested in Listing::FIELDS
        ->not->toContain('select')              // field types in the same constant are not text
        ->and(Catalogue::pseudo('Choose a :thing'))->toBe('[Çĥööšé á :thing]');

    $this->artisan('apx:strings --pseudo')->assertSuccessful();
    $json = json_decode(File::get(lang_path(Catalogue::PSEUDO.'.json')), true);
    expect($json['Request consultation'])->toBe('[Ŕéǫúéšŧ çöñšúļŧáŧíöñ]');

    app()->setLocale(Catalogue::PSEUDO);
    app('translator')->setLoaded([]);
    expect(__('Actions for :title', ['title' => 'Copper ore']))->toBe('[Áçŧíöñš ƒöŕ Copper ore]');

    $this->artisan('apx:strings --remove-pseudo')->assertSuccessful();
    expect(File::exists(lang_path(Catalogue::PSEUDO.'.json')))->toBeFalse();
});

it('lists every text the scripts show, so it can be translated', function () {
    $used = [];
    foreach (File::allFiles(resource_path('js')) as $file) {
        preg_match_all("/\\bt\\('((?:[^'\\\\]|\\\\.)*)'\\)/", $file->getContents(), $m);
        $used = [...$used, ...$m[1]];
    }

    expect($used)->not->toBeEmpty()
        ->and(array_values(array_diff(array_unique($used), ScriptText::ALL)))->toBe([]);
    $this->get('/')->assertSee('window.apxText', false);
});
