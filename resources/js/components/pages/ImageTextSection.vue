<script setup lang="ts">
import SectionHeading from '@/components/pages/SectionHeading.vue';
import type { PageImage } from '@/types/pages';

withDefaults(
    defineProps<{
        label: string;
        heading: string;
        image: PageImage;
        imageRight?: boolean;
    }>(),
    {
        imageRight: false,
    },
);
</script>

<template>
    <section class="mx-auto grid max-w-7xl items-center gap-12 px-6 py-20 md:grid-cols-2 lg:px-8 lg:py-28">
        <img :src="image.src" :alt="image.alt" :width="image.width" :height="image.height" loading="lazy" class="mx-auto w-full max-w-md rounded-sm object-cover shadow-sm" :class="{ 'md:order-last': imageRight }" />
        <div class="text-ink-soft">
            <SectionHeading :label="label" :heading="heading" />
            <div class="mt-6 space-y-4 leading-relaxed">
                <slot />
            </div>
        </div>
    </section>
</template>
