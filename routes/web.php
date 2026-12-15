<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectIndexController;
use App\Http\Controllers\ProjectShowController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('portfolio', ProjectIndexController::class)->name('portfolio.index');
Route::get('portfolio/{project:slug}', ProjectShowController::class)->name('portfolio.show');
Route::inertia('diensten/{audience}', 'Placeholder', ['title' => 'Pakketten'])
    ->whereIn('audience', ['particulier', 'zakelijk'])
    ->name('services.audience');
Route::inertia('contact', 'Placeholder', ['title' => 'Contact'])->name('contact');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
