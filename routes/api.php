<?php

use App\Http\Controllers\Api\V1\BlogController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\RecordController;
use Illuminate\Support\Facades\Route;

/*
| Public, read-only API for the future mobile app (Phase 2). No staff endpoints yet:
| add authentication only when the app's requirements are defined.
| Documented in App\Support\Api\OpenApi (served at /api/v1/openapi.json).
*/
Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::get('/', [MetaController::class, 'index'])->name('index');
    Route::get('openapi.json', [MetaController::class, 'openapi'])->name('openapi');

    Route::middleware(['records.live', 'throttle:api-records'])->controller(RecordController::class)->group(function () {
        $code = '[^/]+'; // IDs are file names: any format, spaces included (URL-encoded)
        Route::get('search', 'search')->name('search');
        Route::get('certificates/{code}', 'certificate')->where('code', $code)->name('certificates.show');
        Route::get('videography/{code}', 'video')->where('code', $code)->name('videography.show');
    });

    Route::prefix('blog')->name('blog.')->controller(BlogController::class)->group(function () {
        Route::get('posts', 'posts')->name('posts.index');
        Route::get('posts/{slug}', 'show')->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('posts.show');
        Route::get('categories', 'categories')->name('categories.index');
        Route::get('tags', 'tags')->name('tags.index');
    });
});
