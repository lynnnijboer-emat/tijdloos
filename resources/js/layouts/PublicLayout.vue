<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Facebook, Instagram, Linkedin, Mail, Menu, Phone, Triangle, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import CookieConsentBanner from '@/components/CookieConsentBanner.vue';
import WhatsAppButton from '@/components/WhatsAppButton.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { contact, home, magazine, partners, privacy } from '@/routes';
import { about, business, individuals } from '@/routes/pages';
import { business as processBusiness, individuals as processIndividuals } from '@/routes/pages/process';
import { index as portfolioIndex } from '@/routes/portfolio';
import { audience as servicesAudience } from '@/routes/services';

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
                title: 'Pakketten',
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
                title: 'Pakketten',
                href: servicesAudience({ audience: 'zakelijk' }),
            },
        ],
    },
    { title: 'Contact', href: contact(), isButton: true },
];

const footerLinks: PublicNavLink[] = [
    { title: 'Home', href: home() },
    { title: 'Portfolio', href: portfolioIndex() },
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
const currentYear = new Date().getFullYear();

const page = usePage();
const { openSettings: openCookieSettings } = useCookieConsent();

const isMobileMenuOpen = ref(false);
const isPastOverlayHero = ref(false);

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

onBeforeUnmount(() => window.removeEventListener('scroll', updateHeroScrollState));

function desktopLinkClass(item: PublicNavItem): string {
    if (item.isButton) {
        return 'rounded-full bg-white px-9 text-black hover:bg-sand';
    }

    if (isOnDarkBackground.value) {
        return isActive(item) ? 'text-ink' : 'text-white hover:text-white/70';
    }

    return isActive(item) ? 'text-brand' : 'text-ink-soft hover:text-brand';
}
const openDesktopSubmenu = ref<string | null>(null);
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

function closeDesktopSubmenuOnFocusOut(event: FocusEvent): void {
    const item = event.currentTarget as HTMLElement;

    if (!item.contains(event.relatedTarget as Node | null)) {
        openDesktopSubmenu.value = null;
    }
}

function toggleDesktopSubmenu(title: string): void {
    openDesktopSubmenu.value = openDesktopSubmenu.value === title ? null : title;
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
                <Link :href="home()" class="shrink-0" aria-label="Tijdloos Thuis - home">
                    <img src="/images/logo-mark.png" alt="Tijdloos Thuis" class="size-[50px]" width="150" height="150" />
                </Link>

                <nav aria-label="Hoofdmenu">
                    <ul class="flex items-center">
                        <li v-for="item in navigation" :key="item.title" class="group relative" :class="{ 'ml-4': item.isButton }" @mouseleave="openDesktopSubmenu = null" @focusout="closeDesktopSubmenuOnFocusOut" @keydown.esc="openDesktopSubmenu = null">
                            <div class="flex items-center">
                                <component :is="linkTag(item.href)" :href="toUrl(item.href)" class="block px-4 py-2.5 text-lg leading-5 transition" :class="desktopLinkClass(item)" :aria-current="isActive(item) ? 'page' : undefined">
                                    {{ item.title }}
                                </component>
                                <button v-if="item.children" type="button" class="mr-2 -ml-2 p-1 transition" :class="isOnDarkBackground ? 'text-white hover:text-white/70' : 'text-ink-soft hover:text-brand'" :aria-expanded="openDesktopSubmenu === item.title" :aria-label="`Submenu ${item.title}`" @click="toggleDesktopSubmenu(item.title)">
                                    <Triangle class="size-2.5 rotate-180 fill-current" />
                                </button>
                            </div>

                            <ul v-if="item.children" class="absolute top-full left-0 min-w-44 bg-white shadow-md group-focus-within:block group-hover:block" :class="openDesktopSubmenu === item.title ? 'block' : 'hidden'">
                                <li v-for="child in item.children" :key="child.title">
                                    <component :is="linkTag(child.href)" :href="toUrl(child.href)" class="block px-5 py-[13px] text-base text-[#33373d] transition hover:bg-sand hover:text-brand">
                                        {{ child.title }}
                                    </component>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </nav>
            </div>

            <button type="button" class="fixed top-4 right-4 z-50 flex size-9 items-center justify-center rounded-[3px] bg-[#464646] text-white lg:hidden" :aria-expanded="isMobileMenuOpen" aria-controls="mobile-menu" :aria-label="isMobileMenuOpen ? 'Menu sluiten' : 'Menu openen'" @click="isMobileMenuOpen = !isMobileMenuOpen">
                <X v-if="isMobileMenuOpen" class="size-6" />
                <Menu v-else class="size-6" />
            </button>

            <nav v-show="isMobileMenuOpen" id="mobile-menu" aria-label="Mobiel menu" class="fixed inset-x-4 top-[62px] z-40 max-h-[calc(100vh-78px)] overflow-y-auto bg-white shadow-md lg:hidden">
                <ul>
                    <li v-for="item in navigation" :key="item.title">
                        <div class="flex items-center" :class="isActive(item) ? 'bg-[#3f444b] text-white' : 'text-[#33373d]'">
                            <component :is="linkTag(item.href)" :href="toUrl(item.href)" class="block px-5 py-2.5 text-base" :aria-current="isActive(item) ? 'page' : undefined">
                                {{ item.title }}
                            </component>
                            <button v-if="item.children" type="button" class="p-2" :aria-expanded="openMobileSubmenus.includes(item.title)" :aria-label="`Submenu ${item.title}`" @click="toggleMobileSubmenu(item.title)">
                                <Triangle class="size-2.5 fill-current transition" :class="openMobileSubmenus.includes(item.title) ? 'rotate-0' : 'rotate-180'" />
                            </button>
                        </div>
                        <ul v-if="item.children" v-show="openMobileSubmenus.includes(item.title)" class="pl-4">
                            <li v-for="child in item.children" :key="child.title">
                                <component :is="linkTag(child.href)" :href="toUrl(child.href)" class="block px-5 py-2.5 text-base text-[#33373d]">
                                    {{ child.title }}
                                </component>
                            </li>
                        </ul>
                    </li>
                </ul>
            </nav>
        </header>

        <main class="flex-1" :class="{ 'pt-16 lg:pt-28': !overlayHeader }">
            <slot />
        </main>

        <footer class="bg-ink text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-6 py-16 md:grid-cols-3">
                <div>
                    <h2 class="font-display text-lg font-semibold">Contact</h2>
                    <ul class="mt-4 space-y-3 text-sm text-white/80">
                        <li>
                            <a :href="`mailto:${contactEmail}`" class="inline-flex items-center gap-2 transition hover:text-white">
                                <Mail class="size-4" />
                                {{ contactEmail }}
                            </a>
                        </li>
                        <li>
                            <a :href="contactPhone.href" class="inline-flex items-center gap-2 transition hover:text-white">
                                <Phone class="size-4" />
                                {{ contactPhone.label }}
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-lg font-semibold">Onze pagina's</h2>
                    <ul class="mt-4 space-y-2 text-sm text-white/80">
                        <li v-for="link in footerLinks" :key="link.title">
                            <component :is="linkTag(link.href)" :href="toUrl(link.href)" class="transition hover:text-white">
                                {{ link.title }}
                            </component>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-display text-lg font-semibold">Socials</h2>
                    <ul class="mt-4 flex gap-3">
                        <li v-for="social in socials" :key="social.title">
                            <a :href="social.href" target="_blank" rel="noopener noreferrer" :aria-label="social.title" class="flex size-10 items-center justify-center rounded-full bg-white/10 transition-colors duration-(--duration-hover) ease-soft hover:bg-brand focus-visible:bg-brand">
                                <component :is="social.icon" class="size-5" />
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-2 py-6 pr-24 pl-6 text-xs text-white/60 sm:pr-6">
                    <p>&copy; {{ currentYear }} Tijdloos Thuis</p>
                    <button v-if="page.props.googleTagId" type="button" class="underline-offset-2 transition hover:text-white hover:underline" @click="openCookieSettings">Cookie-instellingen</button>
                </div>
            </div>
        </footer>

        <WhatsAppButton />
        <CookieConsentBanner />
    </div>
</template>
