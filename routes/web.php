<?php

use App\Http\Controllers\Admin\ArtworkReviewController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\RecipeReviewController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\ArtworkController;
use App\Http\Controllers\MySubmissionsController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\SsoController;
use App\Http\Middleware\EnsureUserOwnsSubmission;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/recipes', fn () => redirect()->route('submissions.index', status: 301));

Route::middleware('guest')->controller(SsoController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::get('/login/mnfurs', 'redirect')->middleware('throttle:20,1')->name('login.mnfurs');
    // This path is registered with mnfurs.org as the redirect URI. Changing it breaks log in.
    Route::get('/admin/login/mnfurs/callback', 'callback')->middleware('throttle:20,1')->name('login.mnfurs.callback');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/my-submissions', MySubmissionsController::class)->name('submissions.index');
    Route::controller(RecipeController::class)->middleware(EnsureUserOwnsSubmission::class)->prefix('recipes')->name('recipes.')->group(function () {
        Route::get('/new', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::get('/{recipe:edit_token}', 'show')->name('show');
        Route::get('/{recipe:edit_token}/edit', 'edit')->name('edit');
        Route::put('/{recipe:edit_token}', 'update')->middleware('throttle:60,1')->name('update');
        Route::delete('/{recipe:edit_token}', 'destroy')->middleware('throttle:20,1')->name('destroy');
    });

    Route::controller(ArtworkController::class)->middleware(EnsureUserOwnsSubmission::class)->prefix('artwork')->name('artwork.')->group(function () {
        Route::get('/new', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::get('/{artwork:edit_token}', 'show')->name('show');
        Route::get('/{artwork:edit_token}/edit', 'edit')->name('edit');
        Route::get('/{artwork:edit_token}/file', 'file')->name('file');
        Route::put('/{artwork:edit_token}', 'update')->middleware('throttle:60,1')->name('update');
        Route::delete('/{artwork:edit_token}', 'destroy')->middleware('throttle:20,1')->name('destroy');
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'can:access-admin'])->group(function () {
        Route::get('/', [RecipeReviewController::class, 'index'])->name('recipes.index');
        Route::get('/recipes/{recipe}', [RecipeReviewController::class, 'show'])->name('recipes.show');
        Route::put('/recipes/{recipe}/review', [RecipeReviewController::class, 'update'])->name('recipes.review');

        Route::get('/artwork', [ArtworkReviewController::class, 'index'])->name('artwork.index');
        Route::get('/artwork/{artwork}', [ArtworkReviewController::class, 'show'])->name('artwork.show');
        Route::get('/artwork/{artwork}/file', [ArtworkReviewController::class, 'file'])->name('artwork.file');
        Route::put('/artwork/{artwork}/review', [ArtworkReviewController::class, 'update'])->name('artwork.review');

        Route::get('/book', [BookController::class, 'show'])->name('book.show');
        Route::get('/book/cookbook.pdf', [BookController::class, 'pdf'])->name('book.pdf');
        Route::get('/book/cookbook.epub', [BookController::class, 'epub'])->name('book.epub');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});
