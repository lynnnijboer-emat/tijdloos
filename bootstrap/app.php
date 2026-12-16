<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectTrailingSlash;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /**
         * Trusted proxies come from config/trustedproxy.php (TRUSTED_PROXIES), so none are trusted by default.
         * X-Forwarded-Host is never trusted, and outside local and testing only the APP_URL host (and its
         * subdomains) is accepted, so a forged host cannot end up in redirects or generated URLs.
         */
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->trustHosts();

        $middleware->encryptCookies(except: ['appearance']);

        // The only login is the Filament panel's; the public site has none.
        $middleware->redirectGuestsTo(fn (): string => route('filament.admin.auth.login'));

        $middleware->web(prepend: [
            RedirectTrailingSlash::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        /**
         * Unknown URLs on the public site get the Dutch 404 page in the public layout instead of Laravel's
         * default error page. JSON requests and the Filament admin panel keep their own 404 response.
         */
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $request = $response->request;

            if ($response->statusCode() !== 404 || $request->expectsJson() || $request->is('admin', 'admin/*', 'livewire*')) {
                return null;
            }

            return $response
                ->render('Errors/NotFound', ['title' => 'Pagina niet gevonden'])
                ->withSharedData();
        });
    })->create();
