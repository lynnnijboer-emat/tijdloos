<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CircleCheck } from 'lucide-vue-next';
import PageHero from '@/components/pages/PageHero.vue';
import SectionHeading from '@/components/pages/SectionHeading.vue';
import ProjectCardGrid from '@/components/portfolio/ProjectCardGrid.vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact } from '@/routes';
import { audience as servicesAudience } from '@/routes/services';
import type { ProjectCard } from '@/types/portfolio';
import type { ServiceCard, ServiceDetail } from '@/types/services';

defineProps<{
    service: ServiceDetail;
    otherServices: ServiceCard[];
    serviceProjects: ProjectCard[];
}>();
</script>

<template>
    <!-- The description and details are sanitized server-side by App\Services\HtmlSanitizer. -->
    <!-- eslint-disable vue/no-v-html -->
    <PublicLayout :title="service.title">
        <PageHero :title="service.title">
            <template #label>
                <Link :href="servicesAudience.url(service.audience.value)" class="hover:text-brand-dark">{{ service.audience.label }}</Link>
            </template>
        </PageHero>

        <section class="mx-auto grid max-w-7xl gap-12 px-6 py-20 lg:grid-cols-2 lg:px-8 lg:py-28">
            <div class="space-y-10">
                <div v-if="service.description" class="space-y-4 leading-relaxed text-ink-soft [&_a]:text-brand [&_a]:underline [&_h2]:font-display [&_h2]:text-2xl [&_h2]:text-ink [&_h3]:font-display [&_h3]:text-xl [&_h3]:text-ink [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6" v-html="service.description" />

                <div v-if="service.details">
                    <h2 v-if="service.details_heading" class="font-display text-2xl text-ink">{{ service.details_heading }}</h2>
                    <div class="mt-4 space-y-4 leading-relaxed text-ink-soft [&_a]:text-brand [&_a]:underline [&_h2]:font-display [&_h2]:text-2xl [&_h2]:text-ink [&_h3]:font-display [&_h3]:text-xl [&_h3]:text-ink [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6" v-html="service.details" />
                </div>

                <div v-if="service.expectations.length">
                    <h2 class="font-display text-2xl text-ink">Wat je kunt verwachten</h2>
                    <ul class="mt-4 space-y-3">
                        <li v-for="(expectation, index) in service.expectations" :key="index" class="flex gap-3 text-ink-soft">
                            <span class="mt-2 size-2 shrink-0 rounded-full bg-brand" aria-hidden="true" />
                            <span>{{ expectation }}</span>
                        </li>
                    </ul>
                </div>

                <div v-if="service.features.length">
                    <h2 class="font-display text-2xl text-ink">Eigenschappen</h2>
                    <ul class="mt-4 space-y-3">
                        <li v-for="(feature, index) in service.features" :key="index" class="flex gap-3 text-ink-soft">
                            <span class="mt-2 size-2 shrink-0 rounded-full bg-brand" aria-hidden="true" />
                            <span>{{ feature }}</span>
                        </li>
                    </ul>
                </div>

                <Link :href="contact.url()" class="btn btn-primary"> Plan een kennismaking </Link>
            </div>

            <div v-if="service.image_url || service.price_card" class="space-y-10">
                <ResponsiveImage v-if="service.image_url" :src="service.image_url" :srcset="service.image_srcset" sizes="(min-width: 1024px) 36rem, 100vw" :alt="service.title" class="w-full object-cover" />

                <aside v-if="service.price_card" class="bg-white shadow-sm" aria-label="Prijs">
                    <div v-if="service.price_card.title || service.price_card.subtitle" class="bg-brand px-6 py-5 text-center text-white">
                        <h2 v-if="service.price_card.title" class="font-display text-3xl">{{ service.price_card.title }}</h2>
                        <p v-if="service.price_card.subtitle" class="mt-1 text-sm">{{ service.price_card.subtitle }}</p>
                    </div>
                    <div class="space-y-6 bg-sand px-6 py-8 text-center">
                        <p v-if="service.price_card.price" class="font-display text-5xl text-ink">{{ service.price_card.price }}</p>
                        <ul v-if="service.price_card.features.length" class="mx-auto max-w-sm divide-y divide-stone text-left">
                            <li v-for="(feature, index) in service.price_card.features" :key="index" class="flex items-center justify-center gap-3 py-3 text-ink-soft">
                                <CircleCheck class="size-4 shrink-0 text-brand" aria-hidden="true" />
                                <span>{{ feature }}</span>
                            </li>
                        </ul>
                        <Link :href="contact.url()" class="btn btn-primary"> Plan een kennismaking </Link>
                    </div>
                </aside>
            </div>
        </section>

        <section v-if="serviceProjects.length" class="px-6 pb-20 lg:px-8 lg:pb-28">
            <div class="mx-auto max-w-7xl">
                <SectionHeading label="Portfolio" heading="Projecten met deze dienst" class="mb-10" />
                <ProjectCardGrid :projects="serviceProjects" />
            </div>
        </section>

        <section v-if="otherServices.length" class="bg-sand px-6 py-20 lg:px-8 lg:py-28">
            <div class="mx-auto max-w-7xl">
                <SectionHeading label="Meer diensten" heading="Bekijk ook mijn andere diensten" class="mb-10" />
                <ServiceCardGrid :services="otherServices" />
            </div>
        </section>
    </PublicLayout>
</template>
