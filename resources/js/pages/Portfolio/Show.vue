<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref } from 'vue';
import ImageLightbox from '@/components/ImageLightbox.vue';
import type { LightboxImage } from '@/components/ImageLightbox.vue';
import SectionHeading from '@/components/pages/SectionHeading.vue';
import BeforeAfterSlider from '@/components/portfolio/BeforeAfterSlider.vue';
import type { ProjectComparison } from '@/components/portfolio/BeforeAfterSlider.vue';
import ProjectCardGrid from '@/components/portfolio/ProjectCardGrid.vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact } from '@/routes';
import { index as portfolioIndex } from '@/routes/portfolio';
import type { ProjectCard } from '@/types/portfolio';
import type { ServiceCard } from '@/types/services';

defineProps<{
    project: {
        title: string;
        slug: string;
        /** Document title: the SEO title from the admin, or the title. */
        seoTitle: string;
        content: string;
        coverImageUrl: string | null;
        coverImageSrcset: string;
        images: LightboxImage[];
        comparisons: ProjectComparison[];
    };
    projectServices: ServiceCard[];
    relatedProjects: ProjectCard[];
}>();

const activeImageIndex = ref<number | null>(null);
</script>

<template>
    <PublicLayout :title="project.seoTitle">
        <article>
            <header class="relative flex min-h-72 items-end bg-sand sm:min-h-96">
                <ResponsiveImage v-if="project.coverImageUrl" :src="project.coverImageUrl" :srcset="project.coverImageSrcset" sizes="100vw" alt="" eager class="absolute inset-0 size-full object-cover" />
                <div v-if="project.coverImageUrl" class="absolute inset-0 bg-linear-to-t from-ink/70 to-transparent" aria-hidden="true" />
                <div class="relative mx-auto w-full max-w-7xl px-6 py-10 lg:px-8">
                    <h1 class="font-display text-4xl sm:text-5xl" :class="project.coverImageUrl ? 'text-white' : 'text-ink'">
                        {{ project.title }}
                    </h1>
                </div>
            </header>

            <div class="mx-auto max-w-7xl px-6 py-12 lg:px-8 lg:py-16">
                <Link :href="portfolioIndex()" class="inline-flex items-center gap-2 text-sm text-ink-soft transition-colors duration-(--duration-hover) ease-soft hover:text-brand focus-visible:text-brand">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Terug naar portfolio
                </Link>

                <div class="mt-8 grid gap-10 lg:grid-cols-3">
                    <!-- eslint-disable-next-line vue/no-v-html -- content is sanitized server-side by HtmlSanitizer -->
                    <div class="space-y-4 leading-relaxed text-ink-soft lg:col-span-2 [&_a]:text-brand [&_a]:underline [&_h2]:font-display [&_h2]:text-2xl [&_h2]:text-ink [&_h3]:text-xl [&_h3]:text-ink [&_li]:ml-5 [&_ol]:list-decimal [&_ul]:list-disc" v-html="project.content" />

                    <aside class="lg:col-span-1">
                        <div class="bg-sand p-8">
                            <p class="font-display text-2xl text-ink">Ook zo'n mooi resultaat?</p>
                            <p class="mt-2 text-ink-soft">Vertel me over jouw plannen.</p>
                            <Link :href="contact()" class="mt-6 btn btn-primary"> Plan een kennismaking </Link>
                        </div>
                    </aside>
                </div>

                <section v-if="project.comparisons.length > 0" class="mt-16" aria-labelledby="comparisons-heading">
                    <h2 id="comparisons-heading" class="font-display text-3xl text-ink sm:text-4xl">Voor en na</h2>
                    <p class="mt-2 text-ink-soft">Schuif over de foto om het verschil te zien.</p>
                    <div class="mt-6 grid gap-10" :class="project.comparisons.length > 1 ? 'lg:grid-cols-2' : 'max-w-4xl'">
                        <BeforeAfterSlider v-for="comparison in project.comparisons" :key="comparison.id" :comparison="comparison" />
                    </div>
                </section>

                <section v-if="project.images.length > 0" class="mt-16" aria-labelledby="gallery-heading">
                    <h2 id="gallery-heading" class="font-display text-3xl text-ink sm:text-4xl">Foto's</h2>
                    <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        <li v-for="(image, index) in project.images" :key="image.id">
                            <button type="button" class="group block aspect-square w-full overflow-hidden bg-stone focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 focus-visible:outline-none" :aria-label="`Foto ${index + 1} van ${project.images.length} vergroten${image.alt ? `: ${image.alt}` : ''}`" @click="activeImageIndex = index">
                                <ResponsiveImage :src="image.url" :srcset="image.srcset" sizes="(min-width: 1024px) 18rem, (min-width: 640px) 33vw, 50vw" :alt="image.alt" class="size-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105" />
                            </button>
                        </li>
                    </ul>
                </section>
            </div>
        </article>

        <section v-if="projectServices.length > 0" class="px-6 pb-20 lg:px-8 lg:pb-28">
            <div class="mx-auto max-w-7xl">
                <SectionHeading label="Diensten" heading="Diensten in dit project" class="mb-10" />
                <ServiceCardGrid :services="projectServices" />
            </div>
        </section>

        <section v-if="relatedProjects.length > 0" class="bg-sand px-6 py-20 lg:px-8 lg:py-28">
            <div class="mx-auto max-w-7xl">
                <SectionHeading label="Meer projecten" heading="Bekijk ook deze projecten" class="mb-10" />
                <ProjectCardGrid :projects="relatedProjects" />
            </div>
        </section>

        <ImageLightbox v-model:index="activeImageIndex" :images="project.images" :label="`Fotogalerij ${project.title}`" />
    </PublicLayout>
</template>
