<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatalogPreviewController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\EnsureActiveEmployee;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->group(function (): void {
    Route::get('/', [CatalogController::class, 'index'])->name('home');
    Route::get('/putovanja/{trip:slug}', [CatalogController::class, 'trip'])->name('trips.show');
    Route::get('/hoteli/{hotel:slug}', [CatalogController::class, 'hotel'])->name('hotels.show');
    Route::view('/privatnost', 'catalog.privacy', ['preview' => false])->name('privacy');
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
});

Route::middleware(EnsureActiveEmployee::class)->prefix('admin/preview')->name('admin.preview.')->group(function (): void {
    Route::get('/trips/{trip}', [CatalogPreviewController::class, 'trip'])->name('trips');
    Route::get('/hotels/{hotel}', [CatalogPreviewController::class, 'hotel'])->name('hotels');
});
