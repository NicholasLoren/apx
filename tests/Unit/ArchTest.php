<?php

use Illuminate\Support\Facades\File;

arch('no debugging calls are left in app code')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('enums live in App\Enums')
    ->expect('App\Enums')
    ->toBeEnums();

it('keeps raw hex colours out of Blade views (use theme tokens)', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => preg_match('/(?:bg|text|border|ring|from|to|fill|stroke)-\[#/', $file->getContents()))
        ->map->getRelativePathname()
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
