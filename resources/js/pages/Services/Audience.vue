<script setup lang="ts">
import PageHero from '@/components/pages/PageHero.vue';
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
        <PageHero label="Diensten" :title="audience.label" />

        <section class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
            <ServiceCardGrid :services="services" heading-level="h2" />
        </section>
    </PublicLayout>
</template>
