<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact } from '@/routes';
import { audience as servicesAudience } from '@/routes/services';
import type { ServiceCard, ServiceDetail } from '@/types/services';

defineProps<{
    service: ServiceDetail;
    otherServices: ServiceCard[];
}>();
</script>

<template>
    <!-- The description is sanitized server-side by App\Services\HtmlSanitizer. -->
    <!-- eslint-disable vue/no-v-html -->
    <PublicLayout :title="service.title">
        <section class="bg-sand px-6 py-20 text-center">
            <Link :href="servicesAudience.url(service.audience.value)" class="font-script text-brand hover:text-brand-dark text-3xl">
                {{ service.audience.label }}
            </Link>
            <h1 class="font-display text-ink mt-2 text-4xl md:text-5xl">{{ service.title }}</h1>
        </section>

        <section class="mx-auto grid max-w-6xl gap-12 px-6 py-16 lg:grid-cols-2">
            <div class="space-y-10">
                <div
                    v-if="service.description"
                    class="text-ink-soft [&_a]:text-brand [&_h2]:font-display [&_h2]:text-ink [&_h3]:font-display [&_h3]:text-ink space-y-4 leading-relaxed [&_a]:underline [&_h2]:text-2xl [&_h3]:text-xl [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6"
                    v-html="service.description"
                />

                <div v-if="service.expectations.length">
                    <h2 class="font-display text-ink text-2xl">Wat je kunt verwachten</h2>
                    <ul class="mt-4 space-y-3">
                        <li
                            v-for="(expectation, index) in service.expectations"
                            :key="index"
                            class="text-ink-soft flex gap-3"
                        >
                            <span class="bg-brand mt-2 size-2 shrink-0 rounded-full" aria-hidden="true" />
                            <span>{{ expectation }}</span>
                        </li>
                    </ul>
                </div>

                <div v-if="service.features.length">
                    <h2 class="font-display text-ink text-2xl">Eigenschappen</h2>
                    <ul class="mt-4 space-y-3">
                        <li
                            v-for="(feature, index) in service.features"
                            :key="index"
                            class="text-ink-soft flex gap-3"
                        >
                            <span class="bg-brand mt-2 size-2 shrink-0 rounded-full" aria-hidden="true" />
                            <span>{{ feature }}</span>
                        </li>
                    </ul>
                </div>

                <Link :href="contact.url()" class="bg-brand hover:bg-brand-dark inline-block px-8 py-3 font-medium text-white transition"> Plan een kennismaking </Link>
            </div>

            <div v-if="service.image_url">
                <ResponsiveImage
                    :src="service.image_url"
                    :srcset="service.image_srcset"
                    sizes="(min-width: 1024px) 36rem, 100vw"
                    :alt="service.title"
                    class="w-full object-cover"
                />
            </div>
        </section>

        <section v-if="otherServices.length" class="bg-sand px-6 py-16">
            <div class="mx-auto max-w-6xl">
                <h2 class="font-display text-ink mb-8 text-3xl">Bekijk ook mijn andere diensten</h2>
                <ServiceCardGrid :services="otherServices" />
            </div>
        </section>
    </PublicLayout>
</template>
