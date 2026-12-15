<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\MagazineController;
use App\Http\Controllers\PartnersController;
use App\Http\Controllers\ProjectIndexController;
use App\Http\Controllers\ProjectShowController;
use App\Http\Controllers\RobotsTxtController;
use App\Http\Controllers\ServiceAudienceController;
use App\Http\Controllers\ServiceIndexController;
use App\Http\Controllers\ServiceShowController;
use App\Http\Controllers\SitemapController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('portfolio', ProjectIndexController::class)->name('portfolio.index');
Route::get('portfolio/{project:slug}', ProjectShowController::class)->name('portfolio.show');

Route::get('diensten', ServiceIndexController::class)->name('services.index');
Route::get('diensten/{audience}', ServiceAudienceController::class)->name('services.audience');
Route::get('dienst/{service:slug}', ServiceShowController::class)->name('services.show');

Route::get('partners', PartnersController::class)->name('partners');
Route::get('magazine', MagazineController::class)->name('magazine');

Route::get('contact', [ContactController::class, 'show'])->name('contact');
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', RobotsTxtController::class)->name('robots');

Route::inertia('over-mij', 'Pages/About')->name('pages.about');
Route::inertia('particulier', 'Pages/Individuals')->name('pages.individuals');
Route::inertia('zakelijk', 'Pages/Business')->name('pages.business');
Route::inertia('werkwijze-particulier', 'Pages/ProcessIndividuals')->name('pages.process.individuals');
Route::inertia('werkwijze-zakelijk', 'Pages/ProcessBusiness')->name('pages.process.business');

Route::inertia('privacy', 'Privacy')->name('privacy');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

Route::any('{legacyPath}', LegacyRedirectController::class)
    ->where('legacyPath', '.*')
    ->fallback()
    ->withoutMiddleware(PreventRequestForgery::class);
