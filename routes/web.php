<?php

use App\Http\Controllers\ServiceAudienceController;
use App\Http\Controllers\ServiceIndexController;
use App\Http\Controllers\ServiceShowController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('diensten', ServiceIndexController::class)->name('services.index');
Route::get('diensten/{audience}', ServiceAudienceController::class)->name('services.audience');
Route::get('dienst/{service:slug}', ServiceShowController::class)->name('services.show');

Route::inertia('contact', 'Placeholder', ['title' => 'Contact'])->name('contact');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
