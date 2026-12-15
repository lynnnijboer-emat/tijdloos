import type { Directive } from 'vue';

/**
 * Options for `v-reveal`. A number is shorthand for `{ delay }`.
 *
 * - `delay`: milliseconds to wait before the element animates in.
 * - `fade`: only fade, without the small upward movement.
 */
export type RevealOptions =
    number | { delay?: number; fade?: boolean } | undefined;

/** Milliseconds between the items of a staggered group. */
const STAGGER_STEP = 120;

/** Items from this position on share the last delay, so long grids do not feel slow. */
const STAGGER_LIMIT = 6;

/**
 * The reveal delay for the item at `index` in a staggered group, such as a card grid:
 * `v-reveal="{ delay: revealStagger(index), fade: true }"`.
 */
export function revealStagger(index: number): number {
    return Math.min(Math.max(0, index), STAGGER_LIMIT - 1) * STAGGER_STEP;
}

/** Part of the element that must be visible before it reveals. */
const VISIBLE_THRESHOLD = 0.15;

let observer: IntersectionObserver | null = null;

function showElement(element: Element): void {
    element.setAttribute('data-revealed', '');
    observer?.unobserve(element);
}

function sharedObserver(): IntersectionObserver {
    observer ??= new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    showElement(entry.target);
                }
            }
        },
        { threshold: VISIBLE_THRESHOLD },
    );

    return observer;
}

/**
 * Whether the inline script in app.blade.php turned reveal animations on. It does not for
 * visitors who prefer reduced motion or browsers without IntersectionObserver.
 */
function isRevealEnabled(): boolean {
    return document.documentElement.classList.contains('reveal-enabled');
}

function revealSettings(options: RevealOptions): {
    variant: string;
    delay: number;
} {
    const { delay = 0, fade = false } =
        typeof options === 'number' ? { delay: options } : (options ?? {});

    return { variant: fade ? 'fade' : '', delay: Math.max(0, delay) };
}

/**
 * Fades an element in (with a small upward movement) the first time it scrolls into view.
 *
 * Usage: `v-reveal`, `v-reveal="500"` or `v-reveal="{ delay: 1000, fade: true }"`.
 * The styles live in resources/css/app.css.
 */
export const vReveal: Directive<HTMLElement, RevealOptions> = {
    getSSRProps(binding) {
        const { variant, delay } = revealSettings(binding.value);

        return delay > 0
            ? {
                  'data-reveal': variant,
                  style: { '--reveal-delay': `${delay}ms` },
              }
            : { 'data-reveal': variant };
    },

    beforeMount(element, binding) {
        const { variant, delay } = revealSettings(binding.value);

        element.setAttribute('data-reveal', variant);

        if (delay > 0) {
            element.style.setProperty('--reveal-delay', `${delay}ms`);
        }
    },

    mounted(element) {
        if (!isRevealEnabled()) {
            showElement(element);

            return;
        }

        sharedObserver().observe(element);
    },

    unmounted(element) {
        observer?.unobserve(element);
    },
};

/**
 * Tell the inline fallback timer in app.blade.php that the app has started, so it keeps
 * reveal animations enabled.
 */
export function markRevealReady(): void {
    document.documentElement.setAttribute('data-reveal-ready', '');
}
