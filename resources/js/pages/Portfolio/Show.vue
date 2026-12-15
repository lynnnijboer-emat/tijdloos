<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { ref } from 'vue';
import ImageLightbox from '@/components/ImageLightbox.vue';
import type { LightboxImage } from '@/components/ImageLightbox.vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact } from '@/routes';
import { index as portfolioIndex } from '@/routes/portfolio';

defineProps<{
    project: {
        title: string;
        slug: string;
        content: string;
        coverImageUrl: string | null;
        coverImageSrcset: string;
        images: LightboxImage[];
    };
}>();

const activeImageIndex = ref<number | null>(null);
</script>

<template>
    <PublicLayout :title="project.title">
        <article>
            <header class="bg-sand relative flex min-h-72 items-end sm:min-h-96">
                <ResponsiveImage
                    v-if="project.coverImageUrl"
                    :src="project.coverImageUrl"
                    :srcset="project.coverImageSrcset"
                    sizes="100vw"
                    alt=""
                    eager
                    class="absolute inset-0 size-full object-cover"
                />
                <div
                    v-if="project.coverImageUrl"
                    class="from-ink/60 absolute inset-0 bg-linear-to-t to-transparent"
                    aria-hidden="true"
                />
                <div class="relative mx-auto w-full max-w-6xl px-6 py-10">
                    <h1 class="font-display text-4xl sm:text-5xl" :class="project.coverImageUrl ? 'text-white' : 'text-brand'">
                        {{ project.title }}
                    </h1>
                </div>
            </header>

            <div class="mx-auto max-w-6xl px-6 py-12">
                <Link :href="portfolioIndex()" class="text-ink-soft hover:text-brand focus-visible:text-brand inline-flex items-center gap-2 text-sm transition-colors duration-(--duration-hover) ease-soft">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Terug naar portfolio
                </Link>

                <div class="mt-8 grid gap-10 lg:grid-cols-3">
                    <!-- eslint-disable-next-line vue/no-v-html -- content is sanitized server-side by HtmlSanitizer -->
                    <div class="text-ink-soft [&_a]:text-brand [&_h2]:font-display [&_h2]:text-ink [&_h3]:text-ink space-y-4 leading-relaxed lg:col-span-2 [&_a]:underline [&_h2]:text-2xl [&_h3]:text-xl [&_li]:ml-5 [&_ol]:list-decimal [&_ul]:list-disc" v-html="project.content" />

                    <aside class="lg:col-span-1">
                        <div class="bg-sand p-8">
                            <p class="font-display text-ink text-2xl">Ook zo'n mooi resultaat?</p>
                            <p class="text-ink-soft mt-2">Vertel ons over jouw plannen.</p>
                            <Link :href="contact()" class="bg-brand hover:bg-brand-dark focus-visible:bg-brand-dark focus-visible:ring-brand mt-6 inline-block px-6 py-3 font-medium text-white transition-colors duration-(--duration-hover) ease-soft focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"> Plan een kennismaking </Link>
                        </div>
                    </aside>
                </div>

                <section
                    v-if="project.images.length > 0"
                    class="mt-16"
                    aria-labelledby="gallery-heading"
                >
                    <h2 id="gallery-heading" class="font-display text-ink text-3xl">Foto's</h2>
                    <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        <li v-for="(image, index) in project.images" :key="image.id">
                            <button
                                type="button"
                                class="group bg-stone focus-visible:ring-brand block aspect-square w-full overflow-hidden focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
                                :aria-label="`Foto ${index + 1} van ${project.images.length} vergroten${image.alt ? `: ${image.alt}` : ''}`"
                                @click="activeImageIndex = index"
                            >
                                <ResponsiveImage
                                    :src="image.url"
                                    :srcset="image.srcset"
                                    sizes="(min-width: 1024px) 18rem, (min-width: 640px) 33vw, 50vw"
                                    :alt="image.alt"
                                    class="size-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105"
                                />
                            </button>
                        </li>
                    </ul>
                </section>
            </div>
        </article>

        <ImageLightbox
            v-model:index="activeImageIndex"
            :images="project.images"
            :label="`Fotogalerij ${project.title}`"
        />
    </PublicLayout>
</template>
