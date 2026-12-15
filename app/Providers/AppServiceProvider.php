<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Elektramat\SsoSocialite\ElektramatExtendSocialite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(SocialiteWasCalled::class, [ElektramatExtendSocialite::class, 'handle']);

        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    /**
     * Limit contact form submissions per IP address to slow down spam, plus a global cap
     * because the client IP can be spoofed while all proxies are trusted.
     */
    protected function configureRateLimiting(): void
    {
        $tooManyMessages = fn (): RedirectResponse => back()->withErrors([
            'form' => 'Je hebt al een paar berichten verstuurd. Probeer het later opnieuw.',
        ]);

        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perHour(10)->by('ip:'.$request->ip())->response($tooManyMessages),
            Limit::perHour(100)->by('global')->response($tooManyMessages),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
