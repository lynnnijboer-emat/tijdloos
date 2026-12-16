<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import { show as portfolioShow } from '@/routes/portfolio';
import type { ProjectCard } from '@/types/portfolio';

const props = defineProps<{
    project: ProjectCard;
    headingLevel?: 'h2' | 'h3';
}>();

const categoryNames = computed(() => props.project.categories.map((category) => category.name).join(', '));
</script>

<template>
    <!--
        Photo card like the live site: only the photo at rest; on hover or focus it darkens and zooms while
        the categories, title and place fade in. Devices without hover show the text on a lighter dimming.
    -->
    <Link :href="portfolioShow.url(project.slug)" class="group relative isolate block h-[350px] overflow-hidden bg-stone">
        <ResponsiveImage v-if="project.cover_image_url" :src="project.cover_image_url" :srcset="project.cover_image_srcset" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" alt="" class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105" />
        <span aria-hidden="true" class="absolute inset-0 -z-10 bg-black/35 transition-colors duration-(--duration-zoom) ease-soft group-hover:bg-black/60 group-focus-visible:bg-black/60 [@media(hover:hover)]:bg-black/0" />
        <p v-if="categoryNames" class="absolute top-4 left-4 rounded-full border border-white px-2.5 py-0.5 text-base text-white transition-opacity duration-1000 ease-soft group-hover:opacity-100 group-focus-visible:opacity-100 [@media(hover:hover)]:opacity-0">
            {{ categoryNames }}
        </p>
        <div class="absolute inset-x-0 bottom-0 p-4 text-white">
            <component :is="headingLevel ?? 'h3'" class="font-display text-[28px] leading-tight transition-opacity duration-1000 ease-soft group-hover:opacity-100 group-focus-visible:opacity-100 sm:text-[32px] [@media(hover:hover)]:opacity-0">
                {{ project.title }}
            </component>
            <p v-if="project.location" class="mt-1.5 text-base transition-opacity delay-[333ms] duration-1000 ease-soft group-hover:opacity-100 group-focus-visible:opacity-100 [@media(hover:hover)]:opacity-0">
                {{ project.location }}
            </p>
        </div>
    </Link>
</template>
