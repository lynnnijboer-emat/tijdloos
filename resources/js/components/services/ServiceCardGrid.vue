<script setup lang="ts">
import ServiceCardItem from '@/components/services/ServiceCardItem.vue';
import { revealStagger } from '@/lib/reveal';
import type { ServiceCard } from '@/types/services';

defineProps<{
    services: ServiceCard[];
}>();
</script>

<template>
    <div>
        <div v-if="services.length" class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            <!-- The wrapper carries the reveal, so the card keeps its own hover transition. -->
            <div
                v-for="(service, index) in services"
                :key="service.slug"
                v-reveal="{ delay: revealStagger(index), fade: true }"
                class="grid"
            >
                <ServiceCardItem :service="service" />
            </div>
        </div>
        <p v-else class="text-ink-soft">Er zijn nog geen diensten in dit pakket.</p>
    </div>
</template>
