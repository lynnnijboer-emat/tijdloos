<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import { show as serviceShow } from '@/routes/services';
import type { ServiceCard } from '@/types/services';

defineProps<{
    service: ServiceCard;
    headingLevel?: 'h2' | 'h3';
}>();
</script>

<template>
    <!-- Photo card like the live site: dimmed photo with the title bottom left; on hover the photo zooms, the dimming lifts and an arrow appears. -->
    <Link :href="serviceShow.url(service.slug)" class="group relative isolate block h-[250px] overflow-hidden rounded-[20px] bg-stone">
        <ResponsiveImage v-if="service.image_url" :src="service.image_url" :srcset="service.image_srcset" sizes="(min-width: 1280px) 36rem, (min-width: 640px) 50vw, 100vw" alt="" class="absolute inset-0 -z-10 size-full object-cover transition-transform duration-(--duration-zoom) ease-soft motion-safe:group-hover:scale-105 motion-safe:group-focus-visible:scale-105" />
        <span aria-hidden="true" class="absolute inset-0 -z-10 bg-black/37 transition-colors duration-(--duration-zoom) ease-soft group-hover:bg-transparent group-focus-visible:bg-transparent" />
        <span aria-hidden="true" class="absolute top-8 right-8 flex size-10 items-center justify-center rounded-full bg-white text-ink opacity-0 transition-opacity duration-(--duration-zoom) ease-soft group-hover:opacity-100 group-focus-visible:opacity-100">
            <ArrowRight class="size-5 -rotate-40" />
        </span>
        <component :is="headingLevel ?? 'h3'" class="absolute inset-x-0 bottom-0 p-4 font-display text-[28px] leading-tight text-white sm:text-[32px]">{{ service.title }}</component>
    </Link>
</template>
