import type { VisitOptions } from '@inertiajs/core';
import { createInertiaApp } from '@inertiajs/vue3';
import * as Sentry from '@sentry/vue';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { App, DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import '../css/app.css';
import { initializeTheme } from '@/composables/useAppearance';
import { markRevealReady, vReveal } from '@/lib/reveal';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

/**
 * Site name and tagline shared by HandleInertiaRequests.
 */
type SiteProps = { name: string; tagline: string };

function initializeSentry(app: App): void {
    const dsn = import.meta.env.VITE_SENTRY_DSN;

    if (!dsn) {
        return;
    }

    Sentry.init({
        app,
        dsn,
        environment: import.meta.env.MODE,
        tracesSampleRate: Number(
            import.meta.env.VITE_SENTRY_TRACES_SAMPLE_RATE ?? 0,
        ),
    });
}

/**
 * Cross-fades between pages with the View Transitions API (Inertia skips it in browsers
 * without `document.startViewTransition`). Only real page changes fade: visits that keep
 * state or scroll position, such as the portfolio filter and form submissions, have their
 * own feedback. A `viewTransition` set on the visit itself always wins. The fade's timing
 * lives in resources/css/app.css.
 */
function pageTransitionOptions(options: VisitOptions): VisitOptions {
    if (options.viewTransition !== undefined) {
        return {};
    }

    const isPageChange =
        (options.method ?? 'get') === 'get' &&
        !options.preserveState &&
        !options.preserveScroll;
    const prefersReducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    return { viewTransition: isPageChange && !prefersReducedMotion };
}

createInertiaApp({
    defaults: {
        visitOptions: (_href, options) => pageTransitionOptions(options),
    },
    title: (title, page) => {
        const site = page.props.site as SiteProps | undefined;
        const siteName = site?.name ?? appName;

        // Keep in sync with App\Services\SeoMeta::resolve(), which renders the same title server-side.
        if (title) {
            return `${title} - ${siteName}`;
        }

        return site?.tagline ? `${siteName} - ${site.tagline}` : siteName;
    },
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App: InertiaApp, props, plugin }) {
        const app = createApp({ render: () => h(InertiaApp, props) });

        initializeSentry(app);

        app.directive('reveal', vReveal);
        app.use(plugin).mount(el);
        markRevealReady();
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
