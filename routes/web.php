<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\FrontendBlogController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Existing Static Website Homepage
|--------------------------------------------------------------------------
| Serves the untouched `public/index.html` when visiting `/` while keeping
| all other static `.html` pages (`about.html`, `services.html`, etc.)
| served directly by the web server from `public/`.
*/
Route::get('/', function () {
    $indexPath = public_path('index.html');
    if (File::exists($indexPath)) {
        return response(File::get($indexPath), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    return redirect()->route('blogs.index');
});

/*
|--------------------------------------------------------------------------
| Dynamic Blog Frontend & Technical SEO Routes
|--------------------------------------------------------------------------
*/
Route::get('/blogs.html', [FrontendBlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs', [FrontendBlogController::class, 'index'])->name('blogs.index.clean');

// Sitemap XML endpoints
Route::get('/sitemap-blogs.xml', [FrontendBlogController::class, 'sitemap'])->name('sitemap.blogs');
Route::get('/sitemap.xml', [FrontendBlogController::class, 'sitemap'])->name('sitemap.xml');

// 301 Redirect legacy `/blogs/{slug}.html` URLs to clean `/blogs/{slug}`
Route::get('/blogs/{slug}.html', [FrontendBlogController::class, 'redirectLegacyHtml'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('blogs.legacy');

// Dynamic Individual Blog Detail Page
Route::get('/blogs/{slug}', [FrontendBlogController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('blogs.show');

/*
|--------------------------------------------------------------------------
| Admin Panel Authentication Routes (`/admin/login`, Forgot/Reset Password)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    /*
    |----------------------------------------------------------------------
    | Protected Admin CMS Routes (`admin.auth` Middleware)
    |----------------------------------------------------------------------
    */
    Route::middleware('admin.auth')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Blog Management (WordPress-like workflow)
        Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
        Route::get('/blogs/create', [BlogController::class, 'create'])->name('blogs.create');
        Route::post('/blogs', [BlogController::class, 'store'])->name('blogs.store');
        Route::post('/blogs/bulk', [BlogController::class, 'bulkAction'])->name('blogs.bulk');
        Route::post('/blogs/check-slug', [BlogController::class, 'checkSlug'])->name('blogs.check-slug');
        Route::post('/blogs/live-preview', [BlogController::class, 'livePreview'])->name('blogs.live-preview');

        Route::get('/blogs/{blog}/edit', [BlogController::class, 'edit'])->name('blogs.edit');
        Route::put('/blogs/{blog}', [BlogController::class, 'update'])->name('blogs.update');
        Route::delete('/blogs/{blog}', [BlogController::class, 'destroy'])->name('blogs.destroy');
        Route::get('/blogs/{blog}/preview', [BlogController::class, 'preview'])->name('blogs.preview');
        Route::post('/blogs/{blog}/duplicate', [BlogController::class, 'duplicate'])->name('blogs.duplicate');
        Route::post('/blogs/{blog}/toggle-publish', [BlogController::class, 'togglePublish'])->name('blogs.toggle-publish');

        // Categories Management
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Media Library & WYSIWYG Image Uploads
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        Route::put('/media/{medium}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('/media/{medium}', [MediaController::class, 'destroy'])->name('media.destroy');

        // Settings & Admin Account Security
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/site', [SettingsController::class, 'updateSite'])->name('settings.site');
        Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    });
});
