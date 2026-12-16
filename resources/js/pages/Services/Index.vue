<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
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
        <section class="bg-sand px-6 py-20 text-center">
            <p v-reveal="{ fade: true }" class="font-script text-brand text-3xl">Wat ik voor je kan doen</p>
            <h1 v-reveal="{ delay: 120, fade: true }" class="font-display text-ink mt-2 text-4xl md:text-5xl">Diensten</h1>
        </section>

        <section
            v-for="servicePackage in packages"
            :key="servicePackage.audience"
            class="mx-auto max-w-6xl px-6 py-16"
        >
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <h2 class="font-display text-ink text-3xl">{{ servicePackage.label }}</h2>
                <Link :href="servicesAudience.url(servicePackage.audience)" class="text-brand hover:text-brand-dark text-sm font-medium"> Bekijk diensten {{ servicePackage.label.toLowerCase() }} &rarr; </Link>
            </div>
            <ServiceCardGrid :services="servicePackage.services" />
        </section>
    </PublicLayout>
</template>
