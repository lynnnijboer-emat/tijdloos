<script setup lang="ts">
import ServiceCardItem from '@/components/services/ServiceCardItem.vue';
import type { ServiceCard } from '@/types/services';

defineProps<{
    services: ServiceCard[];
}>();
</script>

<template>
    <div>
        <div v-if="services.length" class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            <ServiceCardItem
                v-for="service in services"
                :key="service.slug"
                :service="service"
            />
        </div>
        <p v-else class="text-ink-soft">Er zijn nog geen diensten in dit pakket.</p>
    </div>
</template>
