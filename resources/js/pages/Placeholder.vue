<script setup lang="ts">
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <PublicLayout :title="title">
        <PageHero :title="title">
            <p>Deze pagina is binnenkort beschikbaar.</p>
        </PageHero>
    </PublicLayout>
</template>
