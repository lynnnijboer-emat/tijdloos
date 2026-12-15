import type { Ref } from 'vue';
import { readonly, ref } from 'vue';

export type CookieConsent = 'granted' | 'denied';

declare global {
    interface Window {
        dataLayer?: unknown[];
        gtag?: (...args: unknown[]) => void;
    }
}

export const COOKIE_CONSENT_STORAGE_KEY = 'tijdloos-cookie-consent';

const consent = ref<CookieConsent | null>(null);
const isBannerOpen = ref(false);
let loadedTagId: string | null = null;

function readStoredConsent(): CookieConsent | null {
    try {
        const storedConsent = window.localStorage.getItem(
            COOKIE_CONSENT_STORAGE_KEY,
        );

        return storedConsent === 'granted' || storedConsent === 'denied'
            ? storedConsent
            : null;
    } catch {
        return null;
    }
}

function storeConsent(value: CookieConsent): void {
    consent.value = value;

    try {
        window.localStorage.setItem(COOKIE_CONSENT_STORAGE_KEY, value);
    } catch {
        // Storage can be unavailable (e.g. private mode); the choice then lasts for this page view only.
    }
}

/**
 * Loads the Google tag. Only ever called after the visitor accepted cookies.
 */
function loadGoogleTag(tagId: string): void {
    if (typeof window === 'undefined' || loadedTagId === tagId) {
        return;
    }

    loadedTagId = tagId;
    window.dataLayer = window.dataLayer ?? [];
    window.gtag = function gtag() {
        // gtag.js only understands the `arguments` object, not a rest array.
        // eslint-disable-next-line prefer-rest-params
        window.dataLayer?.push(arguments);
    };
    window.gtag('js', new Date());
    window.gtag('config', tagId);

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(tagId)}`;
    document.head.appendChild(script);
}

/**
 * Removes the Google Analytics cookies (`_ga`, `_ga_*`, `_gid`, `_gat*`) for this host and its parent domains.
 */
function removeAnalyticsCookies(): void {
    const hostnameParts = window.location.hostname.split('.');
    const domains = hostnameParts.map((_, index) =>
        hostnameParts.slice(index).join('.'),
    );

    document.cookie
        .split(';')
        .map((cookie) => (cookie.split('=')[0] ?? '').trim())
        .filter((name) => /^_(ga|gid|gat)/.test(name))
        .forEach((name) => {
            document.cookie = `${name}=;path=/;max-age=0`;
            domains.forEach((domain) => {
                document.cookie = `${name}=;path=/;domain=${domain};max-age=0`;
            });
        });
}

export type UseCookieConsentReturn = {
    consent: Readonly<Ref<CookieConsent | null>>;
    isBannerOpen: Readonly<Ref<boolean>>;
    initialize: (tagId: string) => void;
    accept: (tagId: string) => void;
    decline: () => void;
    openSettings: () => void;
};

export function useCookieConsent(): UseCookieConsentReturn {
    /**
     * Restores the stored choice: loads the tag after an earlier "accept", asks when no choice was made yet.
     */
    function initialize(tagId: string): void {
        consent.value = readStoredConsent();

        if (consent.value === 'granted') {
            loadGoogleTag(tagId);
        }

        if (consent.value === null) {
            isBannerOpen.value = true;
        }
    }

    function accept(tagId: string): void {
        storeConsent('granted');
        isBannerOpen.value = false;
        loadGoogleTag(tagId);
    }

    function decline(): void {
        const wasLoaded = loadedTagId !== null;

        storeConsent('denied');
        isBannerOpen.value = false;
        removeAnalyticsCookies();

        if (wasLoaded) {
            // A loaded tag cannot be unloaded; a fresh page load runs without it.
            window.location.reload();
        }
    }

    function openSettings(): void {
        isBannerOpen.value = true;
    }

    return {
        consent: readonly(consent),
        isBannerOpen: readonly(isBannerOpen),
        initialize,
        accept,
        decline,
        openSettings,
    };
}
