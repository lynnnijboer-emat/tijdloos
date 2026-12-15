<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MagazineController;
use App\Http\Controllers\PartnersController;
use App\Http\Controllers\ProjectIndexController;
use App\Http\Controllers\ProjectShowController;
use App\Http\Controllers\ServiceAudienceController;
use App\Http\Controllers\ServiceIndexController;
use App\Http\Controllers\ServiceShowController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('portfolio', ProjectIndexController::class)->name('portfolio.index');
Route::get('portfolio/{project:slug}', ProjectShowController::class)->name('portfolio.show');

Route::get('diensten', ServiceIndexController::class)->name('services.index');
Route::get('diensten/{audience}', ServiceAudienceController::class)->name('services.audience');
Route::get('dienst/{service:slug}', ServiceShowController::class)->name('services.show');

Route::get('partners', PartnersController::class)->name('partners');
Route::get('magazine', MagazineController::class)->name('magazine');

Route::inertia('contact', 'Placeholder', ['title' => 'Contact'])->name('contact');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
