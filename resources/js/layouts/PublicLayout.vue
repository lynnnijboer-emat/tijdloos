<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { ChevronDown, Facebook, Instagram, Linkedin, Mail, Menu, Phone, X } from 'lucide-vue-next';
import { ref } from 'vue';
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
};

defineProps<{
    title?: string;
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
    { title: 'Contact', href: contact() },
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

        <header class="relative z-40 bg-brand text-white">
            <div class="mx-auto flex h-24 max-w-7xl items-center justify-between px-6">
                <Link
                    :href="home()"
                    class="shrink-0"
                    aria-label="Tijdloos Thuis - home"
                >
                    <img
                        src="/images/logo.png"
                        alt="Tijdloos Thuis"
                        class="h-20 w-auto"
                        width="300"
                        height="278"
                    />
                </Link>

                <nav aria-label="Hoofdmenu" class="hidden lg:block">
                    <ul class="flex items-center gap-1">
                        <li
                            v-for="item in navigation"
                            :key="item.title"
                            class="group relative"
                            @mouseleave="openDesktopSubmenu = null"
                            @focusout="closeDesktopSubmenuOnFocusOut"
                            @keydown.esc="openDesktopSubmenu = null"
                        >
                            <div class="flex items-center">
                                <component
                                    :is="linkTag(item.href)"
                                    :href="toUrl(item.href)"
                                    class="rounded px-3 py-2 text-sm tracking-wide uppercase transition hover:text-sand"
                                    :class="{
                                        'underline decoration-1 underline-offset-8': isActive(item),
                                    }"
                                >
                                    {{ item.title }}
                                </component>
                                <button
                                    v-if="item.children"
                                    type="button"
                                    class="-ml-2 rounded p-1 transition hover:text-sand"
                                    :aria-expanded="openDesktopSubmenu === item.title"
                                    :aria-label="`Submenu ${item.title}`"
                                    @click="toggleDesktopSubmenu(item.title)"
                                >
                                    <ChevronDown class="size-4" />
                                </button>
                            </div>

                            <ul
                                v-if="item.children"
                                class="absolute top-full left-0 min-w-48 rounded-b bg-white py-2 text-ink shadow-lg group-focus-within:block group-hover:block"
                                :class="openDesktopSubmenu === item.title ? 'block' : 'hidden'"
                            >
                                <li v-for="child in item.children" :key="child.title">
                                    <component
                                        :is="linkTag(child.href)"
                                        :href="toUrl(child.href)"
                                        class="block px-4 py-2 text-sm transition hover:bg-sand hover:text-brand"
                                    >
                                        {{ child.title }}
                                    </component>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </nav>

                <button
                    type="button"
                    class="rounded p-2 lg:hidden"
                    :aria-expanded="isMobileMenuOpen"
                    aria-controls="mobile-menu"
                    :aria-label="isMobileMenuOpen ? 'Menu sluiten' : 'Menu openen'"
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                >
                    <X v-if="isMobileMenuOpen" class="size-7" />
                    <Menu v-else class="size-7" />
                </button>
            </div>

            <nav
                v-show="isMobileMenuOpen"
                id="mobile-menu"
                aria-label="Mobiel menu"
                class="border-t border-white/20 bg-brand-dark lg:hidden"
            >
                <ul class="px-6 py-4">
                    <li
                        v-for="item in navigation"
                        :key="item.title"
                        class="border-b border-white/10 last:border-b-0"
                    >
                        <div class="flex items-center justify-between">
                            <component
                                :is="linkTag(item.href)"
                                :href="toUrl(item.href)"
                                class="block flex-1 py-3 tracking-wide uppercase"
                                :class="{ 'text-sand': isActive(item) }"
                            >
                                {{ item.title }}
                            </component>
                            <button
                                v-if="item.children"
                                type="button"
                                class="p-3"
                                :aria-expanded="openMobileSubmenus.includes(item.title)"
                                :aria-label="`Submenu ${item.title}`"
                                @click="toggleMobileSubmenu(item.title)"
                            >
                                <ChevronDown
                                    class="size-5 transition"
                                    :class="{
                                        'rotate-180': openMobileSubmenus.includes(item.title),
                                    }"
                                />
                            </button>
                        </div>
                        <ul
                            v-if="item.children"
                            v-show="openMobileSubmenus.includes(item.title)"
                            class="pb-3 pl-4"
                        >
                            <li v-for="child in item.children" :key="child.title">
                                <component
                                    :is="linkTag(child.href)"
                                    :href="toUrl(child.href)"
                                    class="block py-2 text-sm text-white/90"
                                >
                                    {{ child.title }}
                                </component>
                            </li>
                        </ul>
                    </li>
                </ul>
            </nav>
        </header>

        <main class="flex-1">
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
                                class="flex size-10 items-center justify-center rounded-full bg-white/10 transition hover:bg-brand"
                            >
                                <component :is="social.icon" class="size-5" />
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
