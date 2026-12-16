<script setup lang="ts">
/**
 * The heading of a section: an optional handwritten label above a display heading, with the
 * same sizes, spacing and reveal on every page. The `label` slot replaces the label text,
 * for example with a link.
 */
withDefaults(
    defineProps<{
        heading: string;
        label?: string;
        level?: 'h1' | 'h2';
    }>(),
    {
        label: undefined,
        level: 'h2',
    },
);
</script>

<template>
    <div>
        <p v-if="label || $slots.label" v-reveal="{ fade: true }" class="font-script text-3xl text-brand">
            <slot name="label">{{ label }}</slot>
        </p>
        <component :is="level" v-reveal="{ delay: 120, fade: true }" class="font-display text-ink" :class="[level === 'h1' ? 'text-4xl sm:text-5xl' : 'text-3xl sm:text-4xl', { 'mt-2': label || $slots.label }]">
            {{ heading }}
        </component>
    </div>
</template>
