<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

test('the admin login page only offers email and password', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertDontSee('SSO')
        ->assertDontSee('oauth');
});

test('no sso routes are registered', function () {
    expect(Route::has('socialite.filament.admin.oauth.redirect'))->toBeFalse()
        ->and(Route::has('socialite.filament.admin.oauth.callback'))->toBeFalse();
});

test('the socialite users table no longer exists', function () {
    expect(Schema::hasTable('socialite_users'))->toBeFalse();
});

test('admin login page has no public registration route', function () {
    $this->get('/admin/register')->assertNotFound();
});

test('guests are redirected to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('user implements filament user contract so panel access works outside local', function () {
    $user = User::factory()->make();

    expect($user)->toBeInstanceOf(FilamentUser::class)
        ->and($user->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

test('authenticated user can access the admin panel in production environment', function () {
    app()['env'] = 'production';

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertSuccessful();
});
