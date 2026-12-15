<script setup lang="ts">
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
        <img
            :src="image.src"
            :alt="image.alt"
            :width="image.width"
            :height="image.height"
            loading="lazy"
            class="mx-auto w-full max-w-md rounded-sm object-cover shadow-sm"
            :class="{ 'md:order-last': imageRight }"
        />
        <div class="text-ink-soft">
            <p v-reveal="{ fade: true }" class="font-script text-3xl text-brand">{{ label }}</p>
            <h2 v-reveal="{ delay: 120, fade: true }" class="mt-2 font-display text-3xl text-ink sm:text-4xl">{{ heading }}</h2>
            <div class="mt-6 space-y-4 leading-relaxed">
                <slot />
            </div>
        </div>
    </section>
</template>
