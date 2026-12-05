<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlogAdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site (existing static pages are served from public/ as-is;
| only the blog section is dynamic, rendered with Blade + MySQL)
|--------------------------------------------------------------------------
*/

// Homepage: the original static index.html in public/ is served directly by
// the web server. This fallback covers servers that route "/" to Laravel.
Route::get('/', function () {
    $file = public_path('index.html');
    if (is_file($file)) {
        return response()->file($file);
    }
    abort(404);
});

// Old listing URL -> new listing URL (301).
Route::redirect('blogs.html', '/blogs', 301);

// Dynamic blog listing (replaces blogs.html) + single posts (replace blogs/*.html).
Route::get('blogs', [BlogController::class, 'index'])->name('blogs.index');
Route::get('blogs/{slug}', [BlogController::class, 'show'])->name('blogs.show');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('robots.txt', function (Request $request) {
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /admin/',
        '',
        'Sitemap: '.url('/sitemap.xml'),
        '',
    ];

    return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

/*
|--------------------------------------------------------------------------
| Admin panel (/admin) — authentication required for everything except login
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect(Auth::check() ? '/admin/dashboard' : '/admin/login'));
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware('auth')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Blogs
        Route::post('blogs/bulk', [BlogAdminController::class, 'bulk'])->name('blogs.bulk');
        Route::post('blogs/{blog}/duplicate', [BlogAdminController::class, 'duplicate'])->name('blogs.duplicate');
        Route::get('blogs/{blog}/preview', [BlogAdminController::class, 'preview'])->name('blogs.preview');
        Route::resource('blogs', BlogAdminController::class)->except(['show']);

        // Categories
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        // Media library (+ TinyMCE upload endpoint)
        Route::post('media/tinymce-upload', [MediaController::class, 'tinymceUpload'])->name('media.tinymce-upload');
        Route::post('media/{media}/replace', [MediaController::class, 'replace'])->name('media.replace');
        Route::resource('media', MediaController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['media' => 'media']);

        // Settings
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
