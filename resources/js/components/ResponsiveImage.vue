<script setup lang="ts">
/**
 * An <img> that lets the browser pick a resized variant from `srcset` (generated server-side by
 * App\Services\ImageVariants). Lazy by default; pass `eager` for the hero image above the fold.
 */
const props = withDefaults(
    defineProps<{
        src: string;
        alt: string;
        srcset?: string;
        sizes?: string;
        eager?: boolean;
    }>(),
    {
        srcset: '',
        sizes: '100vw',
        eager: false,
    },
);
</script>

<template>
    <img
        :src="props.src"
        :srcset="props.srcset || undefined"
        :sizes="props.srcset ? props.sizes : undefined"
        :alt="props.alt"
        :loading="props.eager ? 'eager' : 'lazy'"
        :fetchpriority="props.eager ? 'high' : undefined"
        decoding="async"
    />
</template>
