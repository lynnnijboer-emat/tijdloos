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
    expect(User::factory()->make())->toBeInstanceOf(FilamentUser::class);
});

test('only admins pass the panel access check', function (bool $isAdmin) {
    $user = User::factory()->make(['is_admin' => $isAdmin]);

    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBe($isAdmin);
})->with(['admin' => true, 'non-admin' => false]);

test('new users are not admins by default', function () {
    expect(User::factory()->create()->fresh()?->is_admin)->toBeFalse();
});

test('an admin can access the admin panel in production environment', function () {
    app()['env'] = 'production';

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertSuccessful();
});

test('a non-admin user is forbidden from the admin panel in production environment', function () {
    app()['env'] = 'production';

    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('the grant admin command gives an existing user panel access', function () {
    $user = User::factory()->create();

    $this->artisan('user:grant-admin', ['email' => $user->email])
        ->expectsOutputToContain('heeft nu toegang tot het beheerpaneel')
        ->assertSuccessful();

    expect($user->fresh()?->is_admin)->toBeTrue();
});

test('the grant admin command can revoke panel access', function () {
    User::factory()->admin()->create();
    $user = User::factory()->admin()->create();

    $this->artisan('user:grant-admin', ['email' => $user->email, '--revoke' => true])
        ->assertSuccessful();

    expect($user->fresh()?->is_admin)->toBeFalse();
});

test('the grant admin command refuses to revoke the last admin', function () {
    $user = User::factory()->admin()->create();

    $this->artisan('user:grant-admin', ['email' => $user->email, '--revoke' => true])
        ->expectsOutputToContain('is de laatste beheerder')
        ->assertFailed();

    expect($user->fresh()?->is_admin)->toBeTrue();
});

test('a user whose is_admin attribute is not loaded is denied panel access', function () {
    $user = User::factory()->admin()->create();
    $partialUser = User::query()->select(['id', 'email'])->findOrFail($user->id);

    expect($partialUser->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});

test('the grant admin command fails for an unknown email address', function () {
    $this->artisan('user:grant-admin', ['email' => 'onbekend@example.com'])
        ->expectsOutputToContain('Geen gebruiker gevonden')
        ->assertFailed();
});

test('the is_admin migration keeps existing users as admin', function () {
    $user = User::factory()->create();
    $migration = require database_path('migrations/2026_12_16_090726_add_is_admin_to_users_table.php');

    $migration->down();
    $migration->up();

    expect($user->fresh()?->is_admin)->toBeTrue();
});
