<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <PublicLayout :title="title">
        <section class="mx-auto max-w-3xl px-6 py-24 text-center">
            <h1 class="font-display text-brand text-4xl">{{ title }}</h1>
            <p class="text-ink-soft mt-4">Deze pagina is binnenkort beschikbaar.</p>
        </section>
    </PublicLayout>
</template>
