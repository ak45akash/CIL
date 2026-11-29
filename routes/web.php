<?php

use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');

// Media delivery. Paths on disk are never exposed; files are addressed by UUID.
Route::get('/media/{media}/{variant}/{name?}', [MediaController::class, 'show'])
    ->whereUuid('media')
    ->where('variant', 'original|w\d+|poster')
    ->name('media.show');

Route::middleware(['auth', 'signed'])->group(function () {
    Route::get('/staff-media/{media}/{variant}', [MediaController::class, 'preview'])
        ->whereUuid('media')
        ->where('variant', 'original|w\d+|poster')
        ->name('media.preview');
});

Route::middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::get('/staff-media/{media}/download', [MediaController::class, 'download'])
        ->whereUuid('media')
        ->name('media.download');
});

// Component style guide: local/staging only, never in production.
if (config('cil.styleguide_enabled') && ! app()->isProduction()) {
    Route::view('/styleguide', 'pages.styleguide')->name('styleguide');
}
