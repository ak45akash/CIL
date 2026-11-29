<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');

// Component style guide: local/staging only, never in production.
if (config('cil.styleguide_enabled') && ! app()->isProduction()) {
    Route::view('/styleguide', 'pages.styleguide')->name('styleguide');
}
