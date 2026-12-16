<script setup lang="ts">
import ServiceCardItem from '@/components/services/ServiceCardItem.vue';
import { revealStagger } from '@/lib/reveal';
import type { ServiceCard } from '@/types/services';

withDefaults(
    defineProps<{
        services: ServiceCard[];
        /** h2 when the grid sits directly under the page's h1 instead of under a section h2. */
        headingLevel?: 'h2' | 'h3';
    }>(),
    { headingLevel: 'h3' },
);
</script>

<template>
    <div>
        <div v-if="services.length" class="grid gap-[30px] sm:grid-cols-2">
            <!-- The wrapper carries the reveal, so the card keeps its own hover transition. -->
            <div v-for="(service, index) in services" :key="service.slug" v-reveal="{ delay: revealStagger(index), fade: true }" class="grid">
                <ServiceCardItem :service="service" :heading-level="headingLevel" />
            </div>
        </div>
        <p v-else class="text-ink-soft">Er zijn nog geen diensten in dit pakket.</p>
    </div>
</template>
