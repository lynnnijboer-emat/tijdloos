<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { index as portfolioIndex } from '@/routes/portfolio';

type CategoryOption = {
    name: string;
    slug: string;
};

type ProjectCard = {
    id: number;
    title: string;
    slug: string;
    cover_image_url: string | null;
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

const filterVisitOptions = {
    preserveScroll: true,
    preserveState: true,
};

function filterHref(categorySlug: string | null): string {
    return portfolioIndex.url(categorySlug ? { query: { categorie: categorySlug } } : undefined);
}

function projectHref(slug: string): string {
    return `/portfolio/${slug}`;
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
                <p class="font-script text-brand text-3xl">Ons werk</p>
                <h1 class="font-display text-ink text-4xl sm:text-5xl">Portfolio</h1>
            </header>

            <nav
                v-if="categories.length > 0"
                aria-label="Filter op categorie"
                class="mb-10 flex flex-wrap justify-center gap-2"
            >
                <Link
                    :href="filterHref(null)"
                    v-bind="filterVisitOptions"
                    class="rounded-full border px-5 py-2 text-sm transition-colors"
                    :class="filterButtonClass(activeCategory === null)"
                    :aria-current="activeCategory === null ? 'page' : undefined"
                > Alle </Link>
                <Link
                    v-for="category in categories"
                    :key="category.slug"
                    :href="filterHref(category.slug)"
                    v-bind="filterVisitOptions"
                    class="rounded-full border px-5 py-2 text-sm transition-colors"
                    :class="filterButtonClass(activeCategory === category.slug)"
                    :aria-current="activeCategory === category.slug ? 'page' : undefined"
                >
                    {{ category.name }}
                </Link>
            </nav>

            <p v-if="projects.data.length === 0" class="text-ink-soft text-center">Er zijn nog geen projecten om te tonen.</p>

            <ul v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="project in projects.data" :key="project.id">
                    <Link :href="projectHref(project.slug)" class="group bg-sand block overflow-hidden">
                        <div class="bg-stone aspect-[4/3] overflow-hidden">
                            <img
                                v-if="project.cover_image_url"
                                :src="project.cover_image_url"
                                :alt="project.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                        </div>
                        <div class="p-5">
                            <h2 class="font-display text-ink group-hover:text-brand text-xl">
                                {{ project.title }}
                            </h2>
                            <p v-if="project.categories.length > 0" class="text-ink-soft mt-2 text-sm">
                                {{ project.categories.map((category) => category.name).join(', ') }}
                            </p>
                        </div>
                    </Link>
                </li>
            </ul>

            <nav
                v-if="projects.last_page > 1"
                aria-label="Paginering"
                class="mt-12 flex flex-wrap justify-center gap-2"
            >
                <Link
                    v-if="projects.prev_page_url"
                    :href="projects.prev_page_url"
                    class="min-w-10 rounded border px-3 py-2 text-center text-sm"
                    :class="filterButtonClass(false)"
                > ‹ Vorige </Link>
                <template v-for="(link, linkIndex) in numberedPageLinks" :key="`${linkIndex}-${link.label}`">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="min-w-10 rounded border px-3 py-2 text-center text-sm"
                        :class="filterButtonClass(link.active)"
                    >
                        {{ link.label }}
                    </Link>
                    <span v-else class="border-stone text-stone min-w-10 rounded border px-3 py-2 text-center text-sm">
                        {{ link.label }}
                    </span>
                </template>
                <Link
                    v-if="projects.next_page_url"
                    :href="projects.next_page_url"
                    class="min-w-10 rounded border px-3 py-2 text-center text-sm"
                    :class="filterButtonClass(false)"
                > Volgende › </Link>
            </nav>
        </section>
    </PublicLayout>
</template>
