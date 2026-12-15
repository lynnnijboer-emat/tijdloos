<?php

use App\Http\Controllers\ProjectShowController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('portfolio', 'Placeholder', ['title' => 'Portfolio'])->name('portfolio.index');
Route::get('portfolio/{project:slug}', ProjectShowController::class)->name('portfolio.show');
Route::inertia('contact', 'Placeholder', ['title' => 'Contact'])->name('contact');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
