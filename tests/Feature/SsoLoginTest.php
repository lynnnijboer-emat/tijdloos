<?php

use App\Models\User;
use Elektramat\SsoSocialite\Provider;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

test('elektramat socialite driver is registered', function () {
    config()->set('services.elektramat', [
        'client_id' => 'test-client',
        'client_secret' => 'test-secret',
        'redirect' => 'https://example.test/admin/oauth/callback/elektramat',
        'base_url' => 'https://sso.elektramat.nl',
    ]);

    $driver = Socialite::driver('elektramat');

    expect($driver)->toBeInstanceOf(Provider::class);
});

test('filament socialite oauth routes are registered for the admin panel', function () {
    expect(Route::has('socialite.filament.admin.oauth.redirect'))->toBeTrue()
        ->and(Route::has('socialite.filament.admin.oauth.callback'))->toBeTrue();
});

test('admin login page renders the elektramat sso button', function () {
    config()->set('services.elektramat', [
        'client_id' => 'test-client',
        'client_secret' => 'test-secret',
        'redirect' => 'https://example.test/admin/oauth/callback/elektramat',
        'base_url' => 'https://sso.elektramat.nl',
    ]);

    $response = $this->get('/admin/login');

    $response->assertOk();
    $response->assertSee(__('Log in with Elektramat SSO'));
    $response->assertSee(__('filament-socialite::auth.login-via'));
});

test('admin login page has no public registration route', function () {
    $this->get('/admin/register')->assertNotFound();
});

test('filament socialite restricts sso registration to the emat.nl domain', function () {
    $plugin = Filament::getPanel('admin')
        ->getPlugin('filament-socialite');

    expect($plugin->getDomainAllowList())->toBe(['emat.nl']);
});

test('filament socialite registration is enabled for auto-provisioning', function () {
    $plugin = Filament::getPanel('admin')
        ->getPlugin('filament-socialite');

    expect($plugin->getRegistration())->toBeTrue();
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
