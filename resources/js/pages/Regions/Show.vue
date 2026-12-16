<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PageHero from '@/components/pages/PageHero.vue';
import SectionHeading from '@/components/pages/SectionHeading.vue';
import ProjectCardItem from '@/components/portfolio/ProjectCardItem.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { revealStagger } from '@/lib/reveal';
import { contact } from '@/routes';
import { index as portfolioIndex } from '@/routes/portfolio';
import type { ProjectCard } from '@/types/portfolio';

defineProps<{
    region: {
        name: string;
        title: string;
        heading: string;
        intro: string;
    };
    projects: (ProjectCard & { id: number })[];
}>();
</script>

<template>
    <PublicLayout :title="region.title">
        <PageHero label="Regio" :title="region.heading" />

        <section v-if="region.intro" class="mx-auto max-w-3xl px-6 py-16 lg:py-20">
            <!-- eslint-disable-next-line vue/no-v-html -- the intro is sanitized server-side by HtmlSanitizer -->
            <div class="space-y-4 leading-relaxed text-ink-soft [&_a]:text-brand [&_a]:underline [&_h2]:font-display [&_h2]:text-2xl [&_h2]:text-ink [&_h3]:font-display [&_h3]:text-xl [&_h3]:text-ink [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6" v-html="region.intro" />
        </section>

        <section
            v-if="projects.length > 0"
            class="mx-auto max-w-7xl px-6 pb-16 lg:px-8 lg:pb-20"
            :class="{ 'pt-16 lg:pt-20': !region.intro }"
        >
            <SectionHeading
                label="Portfolio"
                :heading="`Projecten in ${region.name}`"
                class="mb-10 text-center"
            />
            <ul class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="(project, index) in projects"
                    :key="project.id"
                    v-reveal="{ delay: revealStagger(index), fade: true }"
                >
                    <ProjectCardItem :project="project" />
                </li>
            </ul>
            <div class="mt-10 text-center">
                <Link :href="portfolioIndex()" class="btn btn-outline"> Bekijk het hele portfolio </Link>
            </div>
        </section>

        <section class="bg-sand px-6 py-20 text-center lg:py-24">
            <SectionHeading label="Kennismaken" :heading="`Een interieur in ${region.name} laten ontwerpen?`" />
            <p class="mx-auto mt-6 max-w-2xl leading-relaxed text-ink-soft">Vertel me over jouw plannen.</p>
            <Link :href="contact()" class="mt-8 btn btn-primary"> Plan een kennismaking </Link>
        </section>
    </PublicLayout>
</template>
