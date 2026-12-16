<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pause, Play } from 'lucide-vue-next';
import { ref } from 'vue';
import ContactForm from '@/components/ContactForm.vue';
import SectionHeading from '@/components/pages/SectionHeading.vue';
import ProjectCardItem from '@/components/portfolio/ProjectCardItem.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import { useDeferredBackgroundVideo } from '@/composables/useDeferredBackgroundVideo';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { revealStagger } from '@/lib/reveal';
import { contact } from '@/routes';
import { about as aboutPage } from '@/routes/pages';
import { index as portfolioIndex } from '@/routes/portfolio';
import { index as servicesIndex } from '@/routes/services';
import type { ProjectCard } from '@/types/portfolio';
import type { ServiceCard } from '@/types/services';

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

/** Pausing removes the video, so the still photo behind it shows. */
const isHeroVideoPaused = ref(false);

/** Mobile, Save-Data and reduced-motion visitors keep the photo; elsewhere the video loads after the page. */
const shouldLoadHeroVideo = useDeferredBackgroundVideo();

const reviewDateFormatter = new Intl.DateTimeFormat('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' });

function formatReviewDate(date: string): string {
    return reviewDateFormatter.format(new Date(`${date}T00:00:00`));
}
</script>

<template>
    <PublicLayout overlay-header>
        <!-- Hero -->
        <section class="relative isolate flex min-h-[80vh] items-end overflow-hidden bg-ink" data-header-overlay>
            <!-- The hero is at least 80vh tall and the 16:9 photo covers it, so it is at least 142vh wide. -->
            <picture>
                <source
                    type="image/webp"
                    srcset="/images/home/hero-640.webp 640w, /images/home/hero-960.webp 960w, /images/home/hero-1280.webp 1280w, /images/home/hero-1920.webp 1920w"
                    sizes="max(100vw, 142vh)"
                />
                <img
                    src="/images/home/hero.jpg"
                    alt=""
                    width="1920"
                    height="1080"
                    fetchpriority="high"
                    class="absolute inset-0 -z-10 size-full object-cover"
                />
            </picture>
            <!-- Background video like the live site, on md screens and up only (see useDeferredBackgroundVideo); the photo shows until it loads. -->
            <div class="[container-type:size] pointer-events-none absolute inset-0 -z-10 overflow-hidden motion-reduce:hidden" aria-hidden="true">
                <iframe
                    v-if="shouldLoadHeroVideo && !isHeroVideoPaused"
                    :src="heroVideoUrl"
                    title="Sfeervideo Tijdloos Thuis"
                    tabindex="-1"
                    allow="autoplay; fullscreen; picture-in-picture"
                    class="absolute top-1/2 left-1/2 h-[max(100cqh,56.25cqw)] w-[max(100cqw,177.78cqh)] -translate-x-1/2 -translate-y-1/2 border-0"
                />
            </div>
            <div class="absolute inset-0 -z-10 bg-black/55" />
            <div v-if="shouldLoadHeroVideo" class="pointer-events-none absolute inset-x-0 bottom-6 motion-reduce:hidden">
                <div class="mx-auto max-w-7xl px-6 lg:px-8">
                    <button
                        type="button"
                        class="pointer-events-auto flex size-10 items-center justify-center rounded-full bg-black/40 text-white transition-colors duration-(--duration-hover) ease-soft hover:bg-black/60 focus-visible:bg-black/60 focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-black focus-visible:outline-none"
                        :aria-label="isHeroVideoPaused ? 'Video afspelen' : 'Video pauzeren'"
                        @click="isHeroVideoPaused = !isHeroVideoPaused"
                    >
                        <Play
                            v-if="isHeroVideoPaused"
                            class="size-4 fill-current"
                            aria-hidden="true"
                        />
                        <Pause
                            v-else
                            class="size-4 fill-current"
                            aria-hidden="true"
                        />
                    </button>
                </div>
            </div>
            <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-6 pt-40 pb-20 md:flex-row md:items-end md:justify-between lg:px-8">
                <h1 v-reveal="500" class="max-w-3xl font-display text-4xl leading-tight text-white sm:text-5xl lg:text-6xl">Creatieve interieurs met een praktische twist</h1>
                <Link
                    v-reveal="{ delay: 1000, fade: true }"
                    :href="contact.url()"
                    class="btn shrink-0 self-start btn-primary md:self-auto"
                > Plan een kennismaking </Link>
            </div>
        </section>

        <!-- Intro -->
        <section class="bg-sand">
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-6 py-20 md:grid-cols-2 lg:px-8 lg:py-28">
                <img
                    src="/images/home/over-mij.jpg"
                    alt="Mirel"
                    width="768"
                    height="1024"
                    loading="lazy"
                    class="mx-auto w-full max-w-md rounded-sm object-cover shadow-sm"
                />
                <div class="text-ink-soft">
                    <SectionHeading label="Over mij" heading="Hey, leuk dat je er bent!" />
                    <div class="mt-6 space-y-4 leading-relaxed">
                        <p>Ben jij op zoek naar een nieuw interieur of het perfecte meubelstuk?</p>
                        <p>Of je nu particulier bent of als interieurbouwer een doordacht ontwerp nodig hebt, ik help je graag!</p>
                        <p>Met een combinatie van creativiteit en functionaliteit zorg ik voor een interieur dat niet alleen mooi is, maar ook praktisch en passend bij jouw wensen. Van kleuradvies tot maatwerkoplossingen, altijd met oog voor detail en een nuchtere blik.</p>
                        <p>Ben je benieuwd wat ik voor je kan betekenen? Neem gerust contact op!</p>
                    </div>
                    <Link :href="aboutPage.url()" class="mt-8 btn btn-outline"> Meer over mij </Link>
                </div>
            </div>
        </section>

        <!-- Diensten -->
        <section class="bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <SectionHeading label="Diensten" heading="Mijn diensten" />

                <ServiceCardGrid
                    v-if="services.length > 0"
                    :services="services"
                    class="mt-10"
                />

                <Link :href="servicesIndex.url()" class="mt-10 btn btn-primary"> Bekijk alle diensten </Link>
            </div>
        </section>

        <!-- Inspiratie -->
        <section v-if="projects.length > 0" class="bg-sand">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <SectionHeading label="Portfolio" heading="Inspiratie begint hier" />

                <ul class="mt-10 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="(project, index) in projects"
                        :key="project.slug"
                        v-reveal="{ delay: revealStagger(index), fade: true }"
                    >
                        <ProjectCardItem :project="project" />
                    </li>
                </ul>

                <Link :href="portfolioIndex.url()" class="mt-10 btn btn-outline"> Bekijk het portfolio </Link>
            </div>
        </section>

        <!-- Recensies -->
        <section v-if="reviews.length > 0" class="bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <SectionHeading label="Recensies" heading="Recensies van klanten" />

                <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="(review, index) in reviews"
                        :key="index"
                        v-reveal="{ delay: revealStagger(index), fade: true }"
                        class="flex h-full flex-col border border-stone p-6"
                    >
                        <p
                            class="flex gap-0.5 text-lg"
                            role="img"
                            :aria-label="`${review.rating} van ${maxReviewRating} sterren`"
                        >
                            <span
                                v-for="star in maxReviewRating"
                                :key="star"
                                aria-hidden="true"
                                :class="star <= review.rating ? 'text-brand' : 'text-stone'"
                            >&#9733;</span>
                        </p>
                        <blockquote class="mt-4 flex-1 leading-relaxed whitespace-pre-line text-ink-soft">{{ review.body }}</blockquote>
                        <footer class="mt-6 flex flex-wrap items-baseline gap-x-2 text-sm">
                            <span class="font-semibold text-ink">{{ review.author_name }}</span>
                            <time :datetime="review.reviewed_at" class="text-ink-soft">{{ formatReviewDate(review.reviewed_at) }}</time>
                        </footer>
                    </li>
                </ul>

                <a
                    v-if="writeReviewUrl"
                    :href="writeReviewUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mt-10 btn btn-outline"
                > Laat een review achter </a>
            </div>
        </section>

        <!-- Contact call-to-action -->
        <section class="bg-brand text-white">
            <div class="mx-auto grid max-w-7xl gap-12 px-6 py-20 lg:grid-cols-2 lg:px-8">
                <div class="max-w-2xl">
                    <h2 v-reveal="{ fade: true }" class="font-display text-3xl sm:text-4xl">Neem die stap!</h2>
                    <p class="mt-4 leading-relaxed text-white/85">Heb je een vraag of wil je eens vrijblijvend sparren over jouw plannen? Laat een bericht achter, dan neem ik snel contact met je op.</p>
                </div>
                <ContactForm tone="dark" />
            </div>
        </section>
    </PublicLayout>
</template>
