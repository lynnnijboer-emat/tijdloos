<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permanently redirects `/path/` to `/path` for matched GET and HEAD routes.
 *
 * The old WordPress site used trailing slashes. The fallback route is skipped,
 * because the legacy redirects resolve those URLs in a single hop.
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
            $target = $request->getSchemeAndHttpHost().$request->getBaseUrl().rtrim($pathInfo, '/');

            return redirect()->to($queryString !== null ? $target.'?'.$queryString : $target, 301);
        }

        return $next($request);
    }
}
