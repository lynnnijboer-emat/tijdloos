<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permanently redirects `/path/` to `/path` for matched GET and HEAD routes.
 *
 * The old WordPress site used trailing slashes. The fallback route is skipped,
 * because the legacy redirects resolve those URLs in a single hop.
 *
 * The redirect target is a relative path, so the Host or forwarded headers of
 * the request can never send a visitor to another host.
 */
class RedirectTrailingSlash
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pathInfo = $request->getPathInfo();

        if (
            $pathInfo !== '/'
            && str_ends_with($pathInfo, '/')
            && in_array($request->getMethod(), ['GET', 'HEAD'], true)
            && $request->route()?->isFallback !== true
        ) {
            $queryString = $request->getQueryString();
            $target = $request->getBaseUrl().'/'.trim($pathInfo, '/');

            return new RedirectResponse($queryString !== null ? $target.'?'.$queryString : $target, 301);
        }

        return $next($request);
    }
}
