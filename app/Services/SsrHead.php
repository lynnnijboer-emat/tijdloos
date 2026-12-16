<?php

namespace App\Services;

use Inertia\Ssr\SsrState;

/**
 * The head elements of an Inertia server-side render, for app.blade.php.
 *
 * The document title always comes from SeoMeta in app.blade.php, so crawlers see one title,
 * the same one as without SSR. The title the SSR server adds is dropped; after hydration the
 * client keeps managing the title as before.
 */
class SsrHead
{
    /**
     * Render the SSR head for the page without its title, or nothing when SSR is off or failed.
     *
     * @param  array<string, mixed>  $page
     */
    public static function withoutTitle(array $page): string
    {
        $response = app(SsrState::class)->setPage($page)->dispatch();

        if ($response === null) {
            return '';
        }

        return trim((string) preg_replace('/<title\b[^>]*>.*?<\/title>\s*/is', '', (string) $response->head));
    }
}
