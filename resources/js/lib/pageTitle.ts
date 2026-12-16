import type { Page } from '@inertiajs/core';

/**
 * Site name and tagline shared by HandleInertiaRequests.
 */
type SiteProps = { name: string; tagline: string };

/**
 * The document title for a page, used by both the client (app.ts) and the SSR entry (ssr.ts),
 * so the server-rendered title matches the one the browser sets after hydration.
 *
 * Keep in sync with App\Services\SeoMeta::resolve(), which renders the same title in app.blade.php.
 */
export function pageTitle(
    title: string,
    page: Page,
    fallbackName: string,
): string {
    const site = page.props.site as SiteProps | undefined;
    const siteName = site?.name ?? fallbackName;

    if (title) {
        return `${title} - ${siteName}`;
    }

    return site?.tagline ? `${siteName} - ${site.tagline}` : siteName;
}
