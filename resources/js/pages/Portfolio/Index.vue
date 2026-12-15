<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { revealStagger } from '@/lib/reveal';
import { index as portfolioIndex, show as portfolioShow } from '@/routes/portfolio';

type CategoryOption = {
    name: string;
    slug: string;
};

type ProjectCard = {
    id: number;
    title: string;
    slug: string;
    cover_image_url: string | null;
    cover_image_srcset: string;
    categories: CategoryOption[];
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type PaginatedProjects = {
    data: ProjectCard[];
    links: PaginationLink[];
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const props = defineProps<{
    projects: PaginatedProjects;
    categories: CategoryOption[];
    activeCategory: string | null;
}>();

const page = usePage();

/**
 * True while a filter or pagination request runs; the grid dims until the new projects
 * arrive. Inertia fires `finish` after success, errors, network failures and cancelled
 * visits alike, so the grid never stays dimmed.
 */
const isLoadingProjects = ref(false);

/**
 * Set by the first filter or pagination visit. From then on the grid (keyed on the URL)
 * fades in whenever new projects replace it, also after a fast or cached response; the
 * first page load is left to the regular entrance animations.
 */
const hasChangedProjects = ref(false);

function startLoadingProjects(): void {
    isLoadingProjects.value = true;
    hasChangedProjects.value = true;
}

function stopLoadingProjects(): void {
    isLoadingProjects.value = false;
}

/**
 * Inertia swaps in the new page before it fires `finish`; undim before that render so the
 * new grid fades in straight to full opacity. `onFinish` still covers failed visits.
 */
watch(() => page.url, stopLoadingProjects);

const filterVisitOptions = {
    preserveScroll: true,
    preserveState: true,
    onStart: startLoadingProjects,
    onFinish: stopLoadingProjects,
};

const gridLoadingClass = computed(() => [
    'transition-opacity ease-soft motion-reduce:transition-none',
    isLoadingProjects.value ? 'opacity-40 duration-200' : 'opacity-100 duration-(--duration-hover)',
    hasChangedProjects.value ? 'animate-in fade-in motion-reduce:animate-none' : '',
]);

function filterHref(categorySlug: string | null): string {
    return portfolioIndex.url(categorySlug ? { query: { categorie: categorySlug } } : undefined);
}

function projectHref(slug: string): string {
    return portfolioShow.url(slug);
}

/**
 * Laravel's paginator wraps the numbered links in (translated) previous/next
 * entries; those are rendered separately from prev_page_url/next_page_url.
 */
const numberedPageLinks = computed(() => props.projects.links.slice(1, -1));

function filterButtonClass(isActive: boolean): string {
    return isActive ? 'border-brand bg-brand text-white' : 'border-stone bg-white text-ink-soft hover:border-brand hover:text-brand';
}
</script>

<template>
    <PublicLayout title="Portfolio">
        <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-20">
            <header class="mb-10 text-center">
                <p v-reveal="{ fade: true }" class="font-script text-3xl text-brand">Ons werk</p>
                <h1 v-reveal="{ delay: 120, fade: true }" class="font-display text-4xl text-ink sm:text-5xl">Portfolio</h1>
            </header>

            <nav v-if="categories.length > 0" aria-label="Filter op categorie" class="mb-10 flex flex-wrap justify-center gap-2">
                <Link :href="filterHref(null)" v-bind="filterVisitOptions" class="rounded-full border px-5 py-2 text-sm transition-colors" :class="filterButtonClass(activeCategory === null)" :aria-current="activeCategory === null ? 'page' : undefined"> Alle </Link>
                <Link v-for="category in categories" :key="category.slug" :href="filterHref(category.slug)" v-bind="filterVisitOptions" class="rounded-full border px-5 py-2 text-sm transition-colors" :class="filterButtonClass(activeCategory === category.slug)" :aria-current="activeCategory === category.slug ? 'page' : undefined">
                    {{ category.name }}
                </Link>
            </nav>

            <p v-if="projects.data.length === 0" :key="page.url" class="text-center text-ink-soft" :class="gridLoadingClass" :aria-busy="isLoadingProjects">Er zijn nog geen projecten om te tonen.</p>

            <ul v-else :key="page.url" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" :class="gridLoadingClass" :aria-busy="isLoadingProjects">
                <li v-for="(project, index) in projects.data" :key="project.id" v-reveal="{ delay: revealStagger(index), fade: true }">
                    <Link :href="projectHref(project.slug)" class="group block overflow-hidden bg-sand">
                        <div class="aspect-[4/3] overflow-hidden bg-stone">
                            <ResponsiveImage v-if="project.cover_image_url" :src="project.cover_image_url" :srcset="project.cover_image_srcset" sizes="(min-width: 1024px) 26rem, (min-width: 640px) 50vw, 100vw" :alt="project.title" class="h-full w-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105" />
                        </div>
                        <div class="p-5">
                            <h2 class="font-display text-xl text-ink transition-colors duration-(--duration-hover) ease-soft group-hover:text-brand group-focus-visible:text-brand">
                                {{ project.title }}
                            </h2>
                            <p v-if="project.categories.length > 0" class="mt-2 text-sm text-ink-soft">
                                {{ project.categories.map((category) => category.name).join(', ') }}
                            </p>
                        </div>
                    </Link>
                </li>
            </ul>

            <nav v-if="projects.last_page > 1" aria-label="Paginering" class="mt-12 flex flex-wrap justify-center gap-2">
                <Link v-if="projects.prev_page_url" :href="projects.prev_page_url" v-bind="filterVisitOptions" class="min-w-10 rounded border px-3 py-2 text-center text-sm" :class="filterButtonClass(false)"> ‹ Vorige </Link>
                <template v-for="(link, linkIndex) in numberedPageLinks" :key="`${linkIndex}-${link.label}`">
                    <Link v-if="link.url" :href="link.url" v-bind="filterVisitOptions" class="min-w-10 rounded border px-3 py-2 text-center text-sm" :class="filterButtonClass(link.active)">
                        {{ link.label }}
                    </Link>
                    <span v-else class="min-w-10 rounded border border-stone px-3 py-2 text-center text-sm text-stone">
                        {{ link.label }}
                    </span>
                </template>
                <Link v-if="projects.next_page_url" :href="projects.next_page_url" v-bind="filterVisitOptions" class="min-w-10 rounded border px-3 py-2 text-center text-sm" :class="filterButtonClass(false)"> Volgende › </Link>
            </nav>
        </section>
    </PublicLayout>
</template>
