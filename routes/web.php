<?php

use App\Http\Controllers\Admin\BulkCertificateUploadController;
use App\Http\Controllers\Admin\ImportDownloadsController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RecordController;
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

// Staff-only preview of an unpublished certificate, exactly as the frontend
// page will look. Published certificates use the public /?s=CODE address.
Route::middleware(['auth', 'signed'])->controller(RecordController::class)->group(function () {
    Route::get('/certificate-preview/{certificate:id}', 'previewCertificate')->whereNumber('certificate')->name('records.certificate.preview');
    Route::get('/certificate-preview/{certificate:id}/report', 'previewCertificateReport')->whereNumber('certificate')->name('records.certificate.preview.report');
    Route::get('/certificate-preview/{certificate:id}/image/{variant}', 'previewCertificateImage')
        ->whereNumber('certificate')->where('variant', 'original|w\d+')->name('records.certificate.preview.image');
});

Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

// Certificate / video search and result pages (printed QR codes point here).
Route::middleware('records.live')->name('records.')->controller(RecordController::class)->group(function () {
    $code = '[^/]+'; // IDs are file names: any format, spaces included (URL-encoded)
    $certificate = config('cil.records.certificate_path');
    $video = config('cil.records.video_path');

    Route::middleware('throttle:records')->group(function () use ($code, $certificate, $video) {
        Route::get(config('cil.records.search_path'), 'search')->name('search');
        Route::get("{$certificate}/{code}", 'certificate')->where('code', $code)->name('certificate');
        Route::get("{$video}/{code}", 'video')->where('code', $code)->name('video');
    });

    // Files of published records (video seeking makes many range requests, so a looser limit).
    Route::middleware('throttle:record-files')->group(function () use ($code, $certificate, $video) {
        Route::get("{$certificate}/{code}/report", 'certificateReport')->where('code', $code)->name('certificate.report');
        Route::get("{$certificate}/{code}/image/{variant}", 'certificateImage')->where(['code' => $code, 'variant' => 'original|w\d+'])->name('certificate.image');
        Route::get("{$video}/{code}/file", 'videoFile')->where('code', $code)->name('video.file');
        Route::get("{$video}/{code}/poster", 'videoPoster')->where('code', $code)->name('video.poster');
    });
});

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

// Bulk certificate upload sends one file per request so the screen can show
// live per-file progress. 100 files per batch, so the throttle allows that.
Route::middleware(['auth', 'throttle:180,1'])
    ->post('/admin-uploads/certificates/bulk-one', [BulkCertificateUploadController::class, 'store'])
    ->name('admin.certificates.bulk-one');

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
