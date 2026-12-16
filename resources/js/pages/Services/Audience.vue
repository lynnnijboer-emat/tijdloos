<script setup lang="ts">
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { ServiceAudienceOption, ServiceCard } from '@/types/services';

defineProps<{
    audience: ServiceAudienceOption;
    services: ServiceCard[];
}>();
</script>

<template>
    <PublicLayout :title="`Diensten ${audience.label}`">
        <section class="bg-sand px-6 py-20 text-center">
            <p v-reveal="{ fade: true }" class="font-script text-brand text-3xl">Diensten</p>
            <h1 v-reveal="{ delay: 120, fade: true }" class="font-display text-ink mt-2 text-4xl md:text-5xl">{{ audience.label }}</h1>
        </section>

        <section class="mx-auto max-w-6xl px-6 py-16">
            <ServiceCardGrid :services="services" />
        </section>
    </PublicLayout>
</template>
