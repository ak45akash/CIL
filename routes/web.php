<?php

use App\Http\Controllers\Admin\ImportDownloadsController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');

// Fixed website pages, edited in the admin (Website pages).
foreach (config('cil.pages') as $key => $page) {
    Route::get($page['path'], [PageController::class, 'show'])->defaults('page', $key)->name($key === 'home' ? 'home' : "pages.{$key}");
}
Route::get('/page-preview/{page}', [PageController::class, 'preview'])->middleware(['auth', 'signed'])->name('pages.preview');

Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::prefix('blog')->name('blog.')->controller(BlogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/feed', 'feed')->name('feed');
    Route::get('/category/{category:slug}', 'category')->name('category');
    Route::get('/tag/{tag:slug}', 'tag')->name('tag');
    Route::get('/preview/{post}', 'preview')->whereNumber('post')->middleware(['auth', 'signed'])->name('preview');
    Route::get('/{slug}', 'show')->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('show');
});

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

// Staff-only CSV downloads (templates and import error reports).
Route::middleware(['auth', 'throttle:30,1'])->prefix('admin-downloads')->name('admin.')->group(function () {
    Route::get('/certificates/template.csv', [ImportDownloadsController::class, 'certificateTemplate'])->name('certificates.template');
    Route::get('/certificates/field-guide.csv', [ImportDownloadsController::class, 'certificateGuide'])->name('certificates.guide');
    Route::get('/videography/template.csv', [ImportDownloadsController::class, 'videographyTemplate'])->name('videography.template');
    Route::get('/videography/field-guide.csv', [ImportDownloadsController::class, 'videographyGuide'])->name('videography.guide');
    Route::get('/imports/{run}/errors.csv', [ImportDownloadsController::class, 'errors'])->whereNumber('run')->name('imports.errors');
});

// Component style guide: local/staging only, never in production.
if (config('cil.styleguide_enabled') && ! app()->isProduction()) {
    Route::view('/styleguide', 'pages.styleguide')->name('styleguide');
}
