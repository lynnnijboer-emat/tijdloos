<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import { show as serviceShow } from '@/routes/services';
import type { ServiceCard } from '@/types/services';

defineProps<{
    service: ServiceCard;
}>();
</script>

<template>
    <Link :href="serviceShow.url(service.slug)" class="group bg-sand flex flex-col overflow-hidden transition-shadow duration-(--duration-hover) ease-soft hover:shadow-lg focus-visible:shadow-lg">
        <div class="bg-stone aspect-[4/3] overflow-hidden">
            <ResponsiveImage
                v-if="service.image_url"
                :src="service.image_url"
                :srcset="service.image_srcset"
                sizes="(min-width: 1024px) 26rem, (min-width: 640px) 50vw, 100vw"
                :alt="service.title"
                class="size-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105"
            />
        </div>
        <div class="flex flex-1 items-center justify-between gap-4 px-6 py-5">
            <h3 class="font-display text-ink text-xl">{{ service.title }}</h3>
            <span class="text-brand group-hover:text-brand-dark group-focus-visible:text-brand-dark text-sm font-medium transition-colors duration-(--duration-hover) ease-soft">Meer info <span aria-hidden="true" class="inline-block transition-transform duration-(--duration-hover) ease-soft motion-safe:group-hover:translate-x-1 motion-safe:group-focus-visible:translate-x-1">&rarr;</span></span>
        </div>
    </Link>
</template>
