<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

/**
 * The public site offers no login, registration, password reset or account settings: beheerders
 * sign in through the Filament panel on /admin, which has its own login. Fortify stays installed
 * only for the TwoFactorAuthenticatable trait on User, so none of its routes are registered.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }
}
