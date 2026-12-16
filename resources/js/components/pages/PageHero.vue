<script setup lang="ts">
import SectionHeading from '@/components/pages/SectionHeading.vue';

/**
 * The sand-coloured page header every content page opens with: label, h1 and an optional intro.
 */
withDefaults(
    defineProps<{
        title: string;
        label?: string;
    }>(),
    {
        label: undefined,
    },
);
</script>

<template>
    <section class="bg-sand px-6 py-20 text-center lg:py-24">
        <SectionHeading :heading="title" :label="label" level="h1">
            <template v-if="$slots.label" #label>
                <slot name="label" />
            </template>
        </SectionHeading>
        <div v-if="$slots.default" class="mx-auto mt-6 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
            <slot />
        </div>
    </section>
</template>
