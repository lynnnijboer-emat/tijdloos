<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PageHero from '@/components/pages/PageHero.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { audience as servicesAudience } from '@/routes/services';
import type { ServicePackage } from '@/types/services';

defineProps<{
    packages: ServicePackage[];
}>();
</script>

<template>
    <PublicLayout title="Diensten">
        <PageHero label="Wat ik voor je kan doen" title="Diensten" />

        <section v-for="servicePackage in packages" :key="servicePackage.audience" class="mx-auto max-w-7xl px-6 py-16 lg:px-8 lg:py-20">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <h2 class="font-display text-3xl text-ink sm:text-4xl">{{ servicePackage.label }}</h2>
                <Link :href="servicesAudience.url(servicePackage.audience)" class="text-sm font-semibold text-brand underline-offset-4 hover:text-brand-dark hover:underline"> Bekijk diensten {{ servicePackage.label.toLowerCase() }} &rarr; </Link>
            </div>
            <ServiceCardGrid :services="servicePackage.services" />
        </section>
    </PublicLayout>
</template>
