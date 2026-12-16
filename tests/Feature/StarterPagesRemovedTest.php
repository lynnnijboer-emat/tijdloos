<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('starter pages from the Laravel starter kit are not reachable', function (string $method, string $url) {
    $this->call($method, $url)->assertNotFound();
})->with([
    'login' => ['GET', '/login'],
    'login submit' => ['POST', '/login'],
    'logout' => ['POST', '/logout'],
    'register' => ['GET', '/register'],
    'forgot password' => ['GET', '/forgot-password'],
    'forgot password submit' => ['POST', '/forgot-password'],
    'reset password' => ['GET', '/reset-password/some-token'],
    'reset password submit' => ['POST', '/reset-password'],
    'two factor challenge' => ['GET', '/two-factor-challenge'],
    'confirm password' => ['GET', '/user/confirm-password'],
    'two factor settings' => ['POST', '/user/two-factor-authentication'],
    'dashboard' => ['GET', '/dashboard'],
    'settings' => ['GET', '/settings'],
    'profile settings' => ['GET', '/settings/profile'],
    'security settings' => ['GET', '/settings/security'],
    'appearance settings' => ['GET', '/settings/appearance'],
    'password update' => ['PUT', '/settings/password'],
]);

test('starter pages are not reachable for a signed in user either', function (string $url) {
    $this->actingAs(User::factory()->create())
        ->get($url)
        ->assertNotFound();
})->with(['/dashboard', '/settings/profile', '/settings/security']);

test('no starter route names are registered', function (string $name) {
    expect(Route::has($name))->toBeFalse();
})->with([
    'login',
    'logout',
    'register',
    'password.request',
    'password.reset',
    'two-factor.login',
    'password.confirm',
    'dashboard',
    'profile.edit',
    'security.edit',
    'appearance.edit',
    'user-password.update',
]);

test('guests hitting an auth-protected route are sent to the admin login', function () {
    Route::middleware(['web', 'auth'])->get('/test-only-protected', fn () => 'secret');

    $this->get('/test-only-protected')->assertRedirect('/admin/login');
});

test('the shared page props no longer expose the signed in user', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('auth')
            ->missing('sidebarOpen'));
});

test('the starter page components are removed', function (string $path) {
    expect(file_exists(resource_path("js/{$path}")))->toBeFalse();
})->with([
    'pages/Dashboard.vue',
    'pages/auth',
    'pages/settings',
    'layouts/AppLayout.vue',
    'layouts/AuthLayout.vue',
    'layouts/settings',
    'components/AppSidebar.vue',
    'components/NavUser.vue',
]);
