<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { ChevronDown, Facebook, Instagram, Linkedin, Mail, Menu, Phone, Triangle, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import CookieConsentBanner from '@/components/CookieConsentBanner.vue';
import WhatsAppButton from '@/components/WhatsAppButton.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { expand, fade, fadeSlideDown, instantWhen } from '@/lib/transitions';
import { toUrl } from '@/lib/utils';
import { contact, home, magazine, partners, privacy } from '@/routes';
import { about, business, individuals } from '@/routes/pages';
import { business as processBusiness, individuals as processIndividuals } from '@/routes/pages/process';
import { index as portfolioIndex } from '@/routes/portfolio';
import { audience as servicesAudience, index as servicesIndex } from '@/routes/services';

type PublicNavLink = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

type PublicNavItem = PublicNavLink & {
    children?: PublicNavLink[];
    isButton?: boolean;
};

const props = defineProps<{
    title?: string;
    /**
     * The page starts with a dark hero (marked with `data-header-overlay`) that
     * runs behind the floating menu, so the page needs no top spacing.
     */
    overlayHeader?: boolean;
}>();

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const navigation: PublicNavItem[] = [
    { title: 'Home', href: home() },
    { title: 'Portfolio', href: portfolioIndex() },
    { title: 'Over mij', href: about() },
    {
        title: 'Particulier',
        href: individuals(),
        children: [
            { title: 'Werkwijze', href: processIndividuals() },
            {
                title: 'Diensten',
                href: servicesAudience({ audience: 'particulier' }),
            },
        ],
    },
    {
        title: 'Zakelijk',
        href: business(),
        children: [
            { title: 'Werkwijze', href: processBusiness() },
            {
                title: 'Diensten',
                href: servicesAudience({ audience: 'zakelijk' }),
            },
        ],
    },
    { title: 'Contact', href: contact(), isButton: true },
];

const footerLinks: PublicNavLink[] = [
    { title: 'Home', href: home() },
    { title: 'Portfolio', href: portfolioIndex() },
    { title: 'Diensten', href: servicesIndex() },
    { title: 'Over mij', href: about() },
    { title: 'Particulier', href: individuals() },
    { title: 'Zakelijk', href: business() },
    { title: 'Contact', href: contact() },
    { title: 'Partners', href: partners() },
    { title: 'Magazine', href: magazine() },
    { title: 'Privacyverklaring', href: privacy() },
];

const socials = [
    {
        title: 'Instagram',
        href: 'https://www.instagram.com/tijdloosthuis/',
        icon: Instagram,
    },
    {
        title: 'Facebook',
        href: 'https://www.facebook.com/p/Tijdloos-Thuis-100064033450910/',
        icon: Facebook,
    },
    {
        title: 'LinkedIn',
        href: 'https://www.linkedin.com/company/tijdloos-thuis/',
        icon: Linkedin,
    },
];

const contactEmail = 'info@tijdloosthuis.nl';
const contactPhone = { label: '06 29 511 410', href: 'tel:0629511410' };
/** In Dutch time on both the SSR server (UTC) and the browser, so hydration matches around New Year. */
const currentYear = new Intl.DateTimeFormat('nl-NL', { year: 'numeric', timeZone: 'Europe/Amsterdam' }).format(new Date());

const page = usePage();
const { openSettings: openCookieSettings } = useCookieConsent();

const isMobileMenuOpen = ref(false);
const isPastOverlayHero = ref(false);
const mobileMenuButton = ref<HTMLButtonElement | null>(null);

/** The mobile menu shows the contact link as a button below the other links. */
const mobileLinks = navigation.filter((item) => !item.isButton);
const mobileContactLink = navigation.find((item) => item.isButton);

/** While the full-screen mobile menu is open, the page behind it does not scroll. */
watch(isMobileMenuOpen, (isOpen) => document.documentElement.classList.toggle('overflow-hidden', isOpen));

function closeMobileMenu(): void {
    isMobileMenuOpen.value = false;
}

function closeMobileMenuOnEscape(event: KeyboardEvent): void {
    if (event.key === 'Escape' && isMobileMenuOpen.value) {
        closeMobileMenu();
        mobileMenuButton.value?.focus();
    }
}

/** Height of the floating menu including its top offset, in pixels. */
const FLOATING_MENU_BOTTOM = 90;

/**
 * White menu text is only readable while the floating menu sits on top of the dark hero.
 */
const isOnDarkBackground = computed(() => props.overlayHeader === true && !isPastOverlayHero.value);

function updateHeroScrollState(): void {
    const hero = document.querySelector('[data-header-overlay]');

    isPastOverlayHero.value = hero === null || hero.getBoundingClientRect().bottom <= FLOATING_MENU_BOTTOM;
}

onMounted(() => {
    if (props.overlayHeader) {
        updateHeroScrollState();
        window.addEventListener('scroll', updateHeroScrollState, { passive: true });
    }
});

onMounted(() => document.addEventListener('pointerdown', closeDesktopSubmenuOnPointerDownOutside));
onMounted(() => document.addEventListener('keydown', closeMobileMenuOnEscape));

onBeforeUnmount(() => {
    window.removeEventListener('scroll', updateHeroScrollState);
    document.removeEventListener('pointerdown', closeDesktopSubmenuOnPointerDownOutside);
    document.removeEventListener('keydown', closeMobileMenuOnEscape);
    document.documentElement.classList.remove('overflow-hidden');
});

function desktopLinkClass(item: PublicNavItem): string {
    if (item.isButton) {
        return 'rounded-full bg-white px-9 text-black hover:bg-sand';
    }

    if (isOnDarkBackground.value) {
        return isActive(item) ? 'text-white underline decoration-white/70 underline-offset-8' : 'text-white hover:text-white/70';
    }

    return isActive(item) ? 'text-brand underline decoration-brand/50 underline-offset-8' : 'text-ink-soft hover:text-brand';
}
/** The submenu under the mouse pointer. */
const hoveredDesktopSubmenu = ref<string | null>(null);
/** The submenu opened by keyboard focus or pinned open by its toggle button. */
const openDesktopSubmenu = ref<string | null>(null);
/** Escape closes a submenu at once, without its leave transition. */
const isClosingDesktopSubmenuInstantly = ref(false);
const desktopNavigation = ref<HTMLElement | null>(null);
const openMobileSubmenus = ref<string[]>([]);

function isActive(item: PublicNavItem): boolean {
    if (isCurrentUrl(item.href)) {
        return true;
    }

    return (item.children ?? []).some((child) => isCurrentOrParentUrl(child.href));
}

/**
 * Wayfinder routes are Inertia pages; plain string paths point to pages that
 * are not (yet) served by Inertia, so they need a full page load.
 */
function linkTag(href: PublicNavLink['href']): typeof Link | 'a' {
    return typeof href === 'string' ? 'a' : Link;
}

function isDesktopSubmenuOpen(title: string): boolean {
    return hoveredDesktopSubmenu.value === title || openDesktopSubmenu.value === title;
}

function hoverDesktopSubmenu(title: string | null): void {
    isClosingDesktopSubmenuInstantly.value = false;
    hoveredDesktopSubmenu.value = title;
}

/**
 * Only keyboard focus opens a submenu; focus from a mouse click or tap is left to hover and the toggle button.
 */
function openDesktopSubmenuOnFocus(event: FocusEvent, title: string): void {
    if (!(event.target as HTMLElement).matches(':focus-visible')) {
        return;
    }

    isClosingDesktopSubmenuInstantly.value = false;
    openDesktopSubmenu.value = title;
}

function closeDesktopSubmenuOnFocusOut(event: FocusEvent): void {
    const item = event.currentTarget as HTMLElement;

    if (!item.contains(event.relatedTarget as Node | null)) {
        openDesktopSubmenu.value = null;
    }
}

/**
 * A submenu pinned open by its toggle button closes when the visitor clicks or taps elsewhere,
 * also in browsers that do not focus a button on click (so no focusout fires).
 */
function closeDesktopSubmenuOnPointerDownOutside(event: PointerEvent): void {
    if (openDesktopSubmenu.value !== null && !desktopNavigation.value?.contains(event.target as Node | null)) {
        openDesktopSubmenu.value = null;
    }
}

function closeDesktopSubmenuInstantly(): void {
    isClosingDesktopSubmenuInstantly.value = true;
    hoveredDesktopSubmenu.value = null;
    openDesktopSubmenu.value = null;
}

/**
 * Toggles the pinned state only: a submenu that is open because of hover (also the emulated
 * hover of a tap) gets pinned instead of closed.
 */
function toggleDesktopSubmenu(title: string): void {
    isClosingDesktopSubmenuInstantly.value = false;

    if (openDesktopSubmenu.value === title) {
        hoveredDesktopSubmenu.value = null;
        openDesktopSubmenu.value = null;

        return;
    }

    openDesktopSubmenu.value = title;
}

function toggleMobileSubmenu(title: string): void {
    openMobileSubmenus.value = openMobileSubmenus.value.includes(title) ? openMobileSubmenus.value.filter((open) => open !== title) : [...openMobileSubmenus.value, title];
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white font-sans text-ink">
        <Head v-if="title" :title="title" />

        <header>
            <div class="fixed top-4 left-1/2 z-40 hidden -translate-x-1/2 items-center justify-between gap-6 rounded-full bg-[rgb(128_128_128/0.28)] px-[18px] py-3 shadow-[1.5px_0_3px_rgb(0_0_0/0.13)] backdrop-blur-[75px] lg:flex lg:w-[60%] lg:min-w-max">
                <Link
                    :href="home()"
                    class="shrink-0"
                    aria-label="Tijdloos Thuis - home"
                >
                    <img
                        src="/images/logo-mark.png"
                        alt="Tijdloos Thuis"
                        class="size-[50px]"
                        width="150"
                        height="150"
                    />
                </Link>

                <nav ref="desktopNavigation" aria-label="Hoofdmenu">
                    <ul class="flex items-center">
                        <li
                            v-for="item in navigation"
                            :key="item.title"
                            class="relative"
                            :class="{ 'ml-4': item.isButton }"
                            @mouseenter="item.children && hoverDesktopSubmenu(item.title)"
                            @mouseleave="hoverDesktopSubmenu(null)"
                            @focusin="item.children && openDesktopSubmenuOnFocus($event, item.title)"
                            @focusout="closeDesktopSubmenuOnFocusOut"
                            @keydown.esc="closeDesktopSubmenuInstantly"
                        >
                            <div class="flex items-center">
                                <component
                                    :is="linkTag(item.href)"
                                    :href="toUrl(item.href)"
                                    class="block px-4 py-2.5 text-lg leading-5 transition-colors duration-300 ease-soft motion-reduce:transition-none"
                                    :class="desktopLinkClass(item)"
                                    :aria-current="isActive(item) ? 'page' : undefined"
                                >
                                    {{ item.title }}
                                </component>
                                <button
                                    v-if="item.children"
                                    type="button"
                                    class="mr-2 -ml-2 p-2 transition-colors duration-300 ease-soft motion-reduce:transition-none"
                                    :class="isOnDarkBackground ? 'text-white hover:text-white/70' : 'text-ink-soft hover:text-brand'"
                                    :aria-expanded="isDesktopSubmenuOpen(item.title)"
                                    :aria-label="`Submenu ${item.title}`"
                                    @click="toggleDesktopSubmenu(item.title)"
                                >
                                    <Triangle class="size-2.5 rotate-180 fill-current" />
                                </button>
                            </div>

                            <Transition v-if="item.children" v-bind="instantWhen(fadeSlideDown, isClosingDesktopSubmenuInstantly)">
                                <ul v-show="isDesktopSubmenuOpen(item.title)" class="absolute top-full left-0 min-w-44 bg-white shadow-md">
                                    <li v-for="child in item.children" :key="child.title">
                                        <component
                                            :is="linkTag(child.href)"
                                            :href="toUrl(child.href)"
                                            class="block px-5 py-[13px] text-base text-ink-soft transition-colors duration-(--duration-hover) ease-soft hover:bg-sand hover:text-brand focus-visible:bg-sand focus-visible:text-brand"
                                        >
                                            {{ child.title }}
                                        </component>
                                    </li>
                                </ul>
                            </Transition>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Mobile: a floating bar with the logo and the menu button, like the desktop menu. -->
            <div class="fixed inset-x-4 top-4 z-50 flex items-center justify-between rounded-full py-2 pr-2 pl-3 shadow-[1.5px_0_3px_rgb(0_0_0/0.13)] backdrop-blur-[75px] transition-colors duration-(--duration-hover) ease-soft lg:hidden" :class="isMobileMenuOpen ? 'bg-white' : 'bg-[rgb(128_128_128/0.28)]'">
                <Link
                    :href="home()"
                    class="shrink-0"
                    aria-label="Tijdloos Thuis - home"
                    @click="closeMobileMenu"
                >
                    <img
                        src="/images/logo-mark.png"
                        alt="Tijdloos Thuis"
                        class="size-10"
                        width="150"
                        height="150"
                    />
                </Link>
                <button
                    ref="mobileMenuButton"
                    type="button"
                    class="relative flex size-11 items-center justify-center rounded-full bg-ink text-white"
                    :aria-expanded="isMobileMenuOpen"
                    aria-controls="mobile-menu"
                    :aria-label="isMobileMenuOpen ? 'Menu sluiten' : 'Menu openen'"
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                >
                    <Transition v-bind="fade">
                        <X
                            v-if="isMobileMenuOpen"
                            class="absolute inset-0 m-auto size-6"
                            aria-hidden="true"
                        />
                        <Menu
                            v-else
                            class="absolute inset-0 m-auto size-6"
                            aria-hidden="true"
                        />
                    </Transition>
                </button>
            </div>

            <Transition v-bind="fadeSlideDown">
                <nav
                    v-show="isMobileMenuOpen"
                    id="mobile-menu"
                    aria-label="Mobiel menu"
                    class="fixed inset-0 z-45 flex flex-col overflow-y-auto bg-sand px-6 pt-28 pb-10 lg:hidden"
                >
                    <ul class="divide-y divide-ink/10 border-y border-ink/10">
                        <li v-for="item in mobileLinks" :key="item.title">
                            <div class="flex items-center justify-between gap-4">
                                <component
                                    :is="linkTag(item.href)"
                                    :href="toUrl(item.href)"
                                    class="flex-1 py-4 font-display text-2xl transition-colors duration-(--duration-hover) ease-soft"
                                    :class="isActive(item) ? 'text-brand' : 'text-ink hover:text-brand'"
                                    :aria-current="isActive(item) ? 'page' : undefined"
                                    @click="closeMobileMenu"
                                >
                                    {{ item.title }}
                                </component>
                                <button
                                    v-if="item.children"
                                    type="button"
                                    class="flex size-11 shrink-0 items-center justify-center rounded-full text-ink-soft transition-colors duration-(--duration-hover) ease-soft hover:bg-white hover:text-brand"
                                    :aria-expanded="openMobileSubmenus.includes(item.title)"
                                    :aria-label="`Submenu ${item.title}`"
                                    @click="toggleMobileSubmenu(item.title)"
                                >
                                    <ChevronDown
                                        class="size-5 motion-safe:transition-transform motion-safe:duration-200"
                                        :class="{ 'rotate-180': openMobileSubmenus.includes(item.title) }"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>
                            <Transition v-if="item.children" v-bind="expand">
                                <div v-show="openMobileSubmenus.includes(item.title)" class="grid">
                                    <ul class="min-h-0 overflow-hidden">
                                        <li
                                            v-for="child in item.children"
                                            :key="child.title"
                                            class="last:pb-4"
                                        >
                                            <component
                                                :is="linkTag(child.href)"
                                                :href="toUrl(child.href)"
                                                class="block border-l-2 py-2.5 pl-4 text-base transition-colors duration-(--duration-hover) ease-soft"
                                                :class="isCurrentOrParentUrl(child.href) ? 'border-brand text-brand' : 'border-ink/15 text-ink-soft hover:text-brand'"
                                                :aria-current="isCurrentOrParentUrl(child.href) ? 'page' : undefined"
                                                @click="closeMobileMenu"
                                            >
                                                {{ child.title }}
                                            </component>
                                        </li>
                                    </ul>
                                </div>
                            </Transition>
                        </li>
                    </ul>

                    <component
                        :is="linkTag(mobileContactLink.href)"
                        v-if="mobileContactLink"
                        :href="toUrl(mobileContactLink.href)"
                        class="mt-8 btn w-full justify-center btn-primary"
                        :aria-current="isActive(mobileContactLink) ? 'page' : undefined"
                        @click="closeMobileMenu"
                    >
                        {{ mobileContactLink.title }}
                    </component>

                    <div class="mt-auto space-y-1 pt-10 text-sm text-ink-soft">
                        <a :href="`mailto:${contactEmail}`" class="flex items-center gap-2 py-1.5 transition-colors duration-(--duration-hover) ease-soft hover:text-brand">
                            <Mail class="size-4" aria-hidden="true" />
                            {{ contactEmail }}
                        </a>
                        <a :href="contactPhone.href" class="flex items-center gap-2 py-1.5 transition-colors duration-(--duration-hover) ease-soft hover:text-brand">
                            <Phone class="size-4" aria-hidden="true" />
                            {{ contactPhone.label }}
                        </a>
                        <ul class="flex gap-3 pt-4">
                            <li v-for="social in socials" :key="social.title">
                                <a
                                    :href="social.href"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    :aria-label="social.title"
                                    class="flex size-11 items-center justify-center rounded-full bg-white text-ink transition-colors duration-(--duration-hover) ease-soft hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white"
                                >
                                    <component
                                        :is="social.icon"
                                        class="size-5"
                                        aria-hidden="true"
                                    />
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </Transition>
        </header>

        <main class="flex-1" :class="{ 'pt-24 lg:pt-28': !overlayHeader }">
            <slot />
        </main>

        <footer class="bg-ink text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-6 py-16 md:grid-cols-3">
                <div>
                    <h2 class="font-display text-lg font-semibold">Contact</h2>
                    <ul class="mt-4 space-y-3 text-sm text-white/80">
                        <li>
                            <a :href="`mailto:${contactEmail}`" class="inline-flex items-center gap-2 transition hover:text-white">
                                <Mail class="size-4" aria-hidden="true" />
                                {{ contactEmail }}
                            </a>
                        </li>
                        <li>
                            <a :href="contactPhone.href" class="inline-flex items-center gap-2 transition hover:text-white">
                                <Phone class="size-4" aria-hidden="true" />
                                {{ contactPhone.label }}
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-lg font-semibold">Pagina's</h2>
                    <ul class="mt-4 space-y-2 text-sm text-white/80">
                        <li v-for="link in footerLinks" :key="link.title">
                            <component
                                :is="linkTag(link.href)"
                                :href="toUrl(link.href)"
                                class="transition hover:text-white"
                            >
                                {{ link.title }}
                            </component>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-lg font-semibold">Socials</h2>
                    <ul class="mt-4 flex gap-3">
                        <li v-for="social in socials" :key="social.title">
                            <a
                                :href="social.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                :aria-label="social.title"
                                class="flex size-10 items-center justify-center rounded-full bg-white/10 transition-colors duration-(--duration-hover) ease-soft hover:bg-brand focus-visible:bg-brand"
                            >
                                <component
                                    :is="social.icon"
                                    class="size-5"
                                    aria-hidden="true"
                                />
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-2 py-6 pr-24 pl-6 text-xs text-white/60 sm:pr-6">
                    <p>&copy; {{ currentYear }} Tijdloos Thuis</p>
                    <button
                        v-if="page.props.googleTagId"
                        type="button"
                        class="underline-offset-2 transition hover:text-white hover:underline"
                        @click="openCookieSettings"
                    >Cookie-instellingen</button>
                </div>
            </div>
        </footer>

        <WhatsAppButton />
        <CookieConsentBanner />
    </div>
</template>
