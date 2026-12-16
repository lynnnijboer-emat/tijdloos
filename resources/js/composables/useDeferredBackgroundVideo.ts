import { onBeforeUnmount, onMounted, ref } from 'vue';
import type { Ref } from 'vue';

/** Tailwind's `md` breakpoint: smaller screens get the still photo only. */
const backgroundVideoMediaQuery =
    '(min-width: 48rem) and (prefers-reduced-motion: no-preference)';

type NetworkInformation = { saveData?: boolean };

/**
 * Decides whether a decorative background video may load: only on `md` screens and up, without
 * Save-Data or reduced motion, and only once the page has loaded and the browser is idle, so the
 * video never competes with the hero photo (the LCP element). Browser APIs are only read after
 * mounting, so this is safe during server-side rendering.
 */
export function useDeferredBackgroundVideo(): Ref<boolean> {
    const shouldLoadVideo = ref(false);

    let idleCallbackId: number | undefined;
    let timeoutId: number | undefined;

    const loadVideo = (): void => {
        shouldLoadVideo.value = true;
    };

    const loadWhenIdle = (): void => {
        if (typeof window.requestIdleCallback === 'function') {
            idleCallbackId = window.requestIdleCallback(loadVideo, {
                timeout: 2000,
            });
        } else {
            timeoutId = window.setTimeout(loadVideo, 200);
        }
    };

    onMounted(() => {
        const connection = (
            navigator as Navigator & { connection?: NetworkInformation }
        ).connection;

        if (
            connection?.saveData ||
            !window.matchMedia(backgroundVideoMediaQuery).matches
        ) {
            return;
        }

        if (document.readyState === 'complete') {
            loadWhenIdle();
        } else {
            window.addEventListener('load', loadWhenIdle, { once: true });
        }
    });

    onBeforeUnmount(() => {
        window.removeEventListener('load', loadWhenIdle);

        if (idleCallbackId !== undefined) {
            window.cancelIdleCallback(idleCallbackId);
        }

        if (timeoutId !== undefined) {
            window.clearTimeout(timeoutId);
        }
    });

    return shouldLoadVideo;
}
