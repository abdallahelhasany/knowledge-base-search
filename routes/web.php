<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ArticleManagementController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SearchController::class, 'home'])->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/api/search', [SearchController::class, 'api'])->middleware('throttle:60,1')->name('api.search');
Route::get('/articles/{article}', [ArticleController::class, 'show'])->name('articles.show');

Route::get('/login', [AuthController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'store'])->middleware(['guest', 'throttle:6,1']);
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/articles', [ArticleManagementController::class, 'index'])->name('articles.index');
    Route::get('/articles/create', [ArticleManagementController::class, 'create'])->name('articles.create');
    Route::post('/articles', [ArticleManagementController::class, 'store'])->name('articles.store');
    Route::get('/articles/{article}/edit', [ArticleManagementController::class, 'edit'])->name('articles.edit');
    Route::put('/articles/{article}', [ArticleManagementController::class, 'update'])->name('articles.update');
    Route::delete('/articles/{article}', [ArticleManagementController::class, 'destroy'])->name('articles.destroy');
    Route::get('/articles/{article}/searches', [ArticleManagementController::class, 'searches'])->name('articles.searches');

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::post('/reindex', [AnalyticsController::class, 'reindex'])->name('reindex');
});
