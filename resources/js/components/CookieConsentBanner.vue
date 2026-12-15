<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import { slideUpFadeOut } from '@/lib/transitions';
import { privacy } from '@/routes';

const page = usePage();
const googleTagId = computed(() => page.props.googleTagId);
const { isBannerOpen, initialize, accept, decline } = useCookieConsent();
const acceptButton = ref<HTMLButtonElement | null>(null);
const isMounted = ref(false);

onMounted(() => {
    if (googleTagId.value) {
        initialize(googleTagId.value);
    }

    isMounted.value = true;
});

/**
 * Reopening via "Cookie-instellingen" moves focus into the banner; the first visit does not steal focus.
 */
watch(isBannerOpen, async (isOpen, wasOpen) => {
    if (isOpen && !wasOpen && isMounted.value) {
        await nextTick();
        acceptButton.value?.focus();
    }
});

/**
 * The fading banner must not take keyboard input any more (`pointer-events-none` only stops the mouse).
 */
function makeInert(element: Element): void {
    element.setAttribute('inert', '');
}

function acceptCookies(): void {
    if (googleTagId.value) {
        accept(googleTagId.value);
    }
}
</script>

<template>
    <Transition v-bind="slideUpFadeOut" @before-leave="makeInert">
        <section
            v-if="googleTagId && isBannerOpen"
            role="region"
            aria-labelledby="cookie-consent-title"
            class="fixed inset-x-4 bottom-22 z-50 rounded-lg bg-white p-6 text-ink shadow-2xl ring-1 ring-ink/10 sm:right-auto sm:bottom-6 sm:max-w-md print:hidden"
        >
            <h2 id="cookie-consent-title" class="font-display text-lg font-semibold text-brand">Cookies</h2>
            <p class="mt-2 text-sm text-ink-soft">
                Mag ik analytische cookies van Google gebruiken om te zien hoe de website wordt gebruikt? Zonder jouw toestemming worden ze niet geplaatst. Lees meer in de
                <Link :href="privacy()" class="underline underline-offset-2 hover:text-brand">privacyverklaring</Link>.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <button
                    ref="acceptButton"
                    type="button"
                    class="rounded bg-brand px-5 py-2 text-sm font-medium text-white transition hover:bg-brand-dark focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:outline-none"
                    @click="acceptCookies"
                >Accepteren</button>
                <button
                    type="button"
                    class="rounded border border-ink/20 px-5 py-2 text-sm font-medium text-ink transition hover:border-brand hover:text-brand focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:outline-none"
                    @click="decline"
                >Weigeren</button>
            </div>
        </section>
    </Transition>
</template>
