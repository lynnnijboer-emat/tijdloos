<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ContactForm from '@/components/ContactForm.vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { revealStagger } from '@/lib/reveal';
import { contact } from '@/routes';
import { about as aboutPage } from '@/routes/pages';
import { index as portfolioIndex, show as portfolioShow } from '@/routes/portfolio';
import { index as servicesIndex } from '@/routes/services';
import type { ServiceCard } from '@/types/services';

type ProjectCategory = {
    name: string;
    slug: string;
};

type ProjectCard = {
    title: string;
    slug: string;
    cover_image_url: string | null;
    cover_image_srcset: string;
    categories: ProjectCategory[];
};

type ReviewCard = {
    author_name: string;
    rating: number;
    body: string;
    reviewed_at: string;
};

defineProps<{
    services: ServiceCard[];
    projects: ProjectCard[];
    reviews: ReviewCard[];
    maxReviewRating: number;
    writeReviewUrl: string | null;
}>();

/** Vimeo in background mode: autoplays muted and looped without controls; `dnt` turns off Vimeo's tracking cookies. */
const heroVideoUrl = 'https://player.vimeo.com/video/1069875240?h=7136761ce3&background=1&autoplay=1&loop=1&muted=1&autopause=0&dnt=1';

const reviewDateFormatter = new Intl.DateTimeFormat('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' });

function formatReviewDate(date: string): string {
    return reviewDateFormatter.format(new Date(`${date}T00:00:00`));
}
</script>

<template>
    <PublicLayout overlay-header>
        <!-- Hero -->
        <section class="relative isolate flex min-h-[80vh] items-end overflow-hidden bg-ink" data-header-overlay>
            <img src="/images/home/hero.jpg" alt="" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover" />
            <!-- Background video like the live site; the photo shows while it loads and for visitors who prefer reduced motion. -->
            <div class="[container-type:size] pointer-events-none absolute inset-0 -z-10 overflow-hidden motion-reduce:hidden" aria-hidden="true">
                <iframe :src="heroVideoUrl" title="Sfeervideo Tijdloos Thuis" tabindex="-1" allow="autoplay; fullscreen; picture-in-picture" class="absolute top-1/2 left-1/2 h-[max(100cqh,56.25cqw)] w-[max(100cqw,177.78cqh)] -translate-x-1/2 -translate-y-1/2 border-0" />
            </div>
            <div class="absolute inset-0 -z-10 bg-black/55" />
            <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-6 pt-40 pb-20 md:flex-row md:items-end md:justify-between lg:px-8">
                <h1 v-reveal="500" class="max-w-3xl font-display text-4xl leading-tight text-white sm:text-5xl lg:text-6xl">Creatieve interieurs met een praktische twist</h1>
                <Link v-reveal="{ delay: 1000, fade: true }" :href="contact.url()" class="inline-flex shrink-0 items-center self-start rounded-full bg-brand px-8 py-3 text-sm font-semibold tracking-wide text-white transition-colors duration-(--duration-hover) ease-soft hover:bg-brand-dark focus-visible:bg-brand-dark md:self-auto"> Plan een kennismaking </Link>
            </div>
        </section>

        <!-- Intro -->
        <section class="bg-sand">
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-6 py-20 md:grid-cols-2 lg:px-8 lg:py-28">
                <img src="/images/home/over-mij.jpg" alt="Mirel" width="768" height="1024" loading="lazy" class="mx-auto w-full max-w-md rounded-sm object-cover shadow-sm" />
                <div class="text-ink-soft">
                    <p v-reveal="{ fade: true }" class="font-script text-3xl text-brand">Over mij</p>
                    <h2 v-reveal="{ delay: 120, fade: true }" class="mt-2 font-display text-3xl text-ink sm:text-4xl">Hey, leuk dat je er bent!</h2>
                    <div class="mt-6 space-y-4 leading-relaxed">
                        <p>Ben jij op zoek naar een nieuw interieur of het perfecte meubelstuk?</p>
                        <p>Of je nu particulier bent of als interieurbouwer een doordacht ontwerp nodig hebt, ik help je graag!</p>
                        <p>Met een combinatie van creativiteit en functionaliteit zorg ik voor een interieur dat niet alleen mooi is, maar ook praktisch en passend bij jouw wensen. Van kleuradvies tot maatwerkoplossingen, altijd met oog voor detail en een nuchtere blik.</p>
                        <p>Ben je benieuwd wat ik voor je kan betekenen? Neem gerust contact op!</p>
                    </div>
                    <Link :href="aboutPage.url()" class="mt-8 inline-flex items-center rounded-full border border-brand px-8 py-3 text-sm font-semibold tracking-wide text-brand transition-colors duration-(--duration-hover) ease-soft hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white"> Meer over mij </Link>
                </div>
            </div>
        </section>

        <!-- Diensten -->
        <section class="bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <p v-reveal="{ fade: true }" class="font-script text-3xl text-brand">diensten</p>
                <h2 v-reveal="{ delay: 120, fade: true }" class="mt-2 font-display text-3xl text-ink sm:text-4xl">Mijn diensten</h2>

                <ServiceCardGrid v-if="services.length > 0" :services="services" class="mt-10" />

                <Link :href="servicesIndex.url()" class="mt-10 inline-flex items-center rounded-full bg-brand px-8 py-3 text-sm font-semibold tracking-wide text-white transition-colors duration-(--duration-hover) ease-soft hover:bg-brand-dark focus-visible:bg-brand-dark"> Bekijk alle diensten </Link>
            </div>
        </section>

        <!-- Inspiratie -->
        <section v-if="projects.length > 0" class="bg-sand">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <h2 v-reveal="{ fade: true }" class="font-display text-3xl text-ink sm:text-4xl">Inspiratie begint hier</h2>

                <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="(project, index) in projects" :key="project.slug" v-reveal="{ delay: revealStagger(index), fade: true }">
                        <Link :href="portfolioShow.url(project.slug)" class="group block">
                            <div class="aspect-[4/3] overflow-hidden bg-stone">
                                <ResponsiveImage v-if="project.cover_image_url" :src="project.cover_image_url" :srcset="project.cover_image_srcset" sizes="(min-width: 1024px) 26rem, (min-width: 640px) 50vw, 100vw" :alt="project.title" class="size-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105" />
                            </div>
                            <h3 class="mt-4 text-lg font-semibold text-ink transition-colors duration-(--duration-hover) ease-soft group-hover:text-brand group-focus-visible:text-brand">
                                {{ project.title }}
                            </h3>
                            <ul v-if="project.categories.length > 0" class="mt-2 flex flex-wrap gap-2">
                                <li v-for="category in project.categories" :key="category.slug" class="rounded-full bg-white px-3 py-1 text-xs text-ink-soft">
                                    {{ category.name }}
                                </li>
                            </ul>
                        </Link>
                    </li>
                </ul>

                <Link :href="portfolioIndex.url()" class="mt-10 inline-flex items-center rounded-full border border-brand px-8 py-3 text-sm font-semibold tracking-wide text-brand transition-colors duration-(--duration-hover) ease-soft hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white"> Bekijk het portfolio </Link>
            </div>
        </section>

        <!-- Recensies -->
        <section v-if="reviews.length > 0" class="bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <p v-reveal="{ fade: true }" class="font-script text-3xl text-brand">recensies</p>
                <h2 v-reveal="{ delay: 120, fade: true }" class="mt-2 font-display text-3xl text-ink sm:text-4xl">Recensies van klanten</h2>

                <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="(review, index) in reviews" :key="index" v-reveal="{ delay: revealStagger(index), fade: true }" class="flex h-full flex-col border border-stone p-6">
                        <p class="flex gap-0.5 text-lg" role="img" :aria-label="`${review.rating} van ${maxReviewRating} sterren`">
                            <span v-for="star in maxReviewRating" :key="star" aria-hidden="true" :class="star <= review.rating ? 'text-brand' : 'text-stone'">&#9733;</span>
                        </p>
                        <blockquote class="mt-4 flex-1 leading-relaxed whitespace-pre-line text-ink-soft">{{ review.body }}</blockquote>
                        <footer class="mt-6 flex flex-wrap items-baseline gap-x-2 text-sm">
                            <span class="font-semibold text-ink">{{ review.author_name }}</span>
                            <time :datetime="review.reviewed_at" class="text-ink-soft">{{ formatReviewDate(review.reviewed_at) }}</time>
                        </footer>
                    </li>
                </ul>

                <a v-if="writeReviewUrl" :href="writeReviewUrl" target="_blank" rel="noopener noreferrer" class="mt-10 inline-flex items-center rounded-full border border-brand px-8 py-3 text-sm font-semibold tracking-wide text-brand transition-colors duration-(--duration-hover) ease-soft hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white"> Laat een review achter </a>
            </div>
        </section>

        <!-- Contact call-to-action -->
        <section class="bg-brand text-white">
            <div class="mx-auto grid max-w-7xl gap-12 px-6 py-20 lg:grid-cols-2 lg:px-8">
                <div class="max-w-2xl">
                    <h2 v-reveal="{ fade: true }" class="font-display text-3xl sm:text-4xl">Neem die stap!</h2>
                    <p class="mt-4 leading-relaxed text-white/85">Met een combinatie van creativiteit en functionaliteit zorg ik voor een interieur dat niet alleen mooi is, maar ook praktisch en passend bij jouw wensen. Van kleuradvies tot maatwerkoplossingen, altijd met oog voor detail en een nuchtere blik.</p>
                </div>
                <ContactForm tone="dark" />
            </div>
        </section>
    </PublicLayout>
</template>
