<?php

use Illuminate\Support\Facades\Route;

/*
| Public pages are server-rendered Blade; interactive parts are Livewire.
| Areas are grouped as in docs/04-technology-stack.md §8. Everyone signs in
| to one dashboard that follows their permissions (D-11); queues at /horizon
| (Admin only).
*/

Route::view('/', 'pages.home')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/account', fn () => view('pages.account', ['user' => auth()->user()]))->name('account');
});

// APX UI reference: open locally and on staging; staff-only in production.
Route::get('/styleguide', fn () => view('pages.styleguide'))
    ->middleware('styleguide')
    ->name('styleguide');
