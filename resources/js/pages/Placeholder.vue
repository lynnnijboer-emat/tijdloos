<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <PublicLayout :title="title">
        <section class="mx-auto max-w-3xl px-6 py-24 text-center">
            <h1 class="font-display text-4xl text-brand">{{ title }}</h1>
            <p class="mt-4 text-ink-soft">Deze pagina is binnenkort beschikbaar.</p>
        </section>
    </PublicLayout>
</template>
