<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CircleCheck } from 'lucide-vue-next';
import PageHero from '@/components/pages/PageHero.vue';
import SectionHeading from '@/components/pages/SectionHeading.vue';
import ProjectCardGrid from '@/components/portfolio/ProjectCardGrid.vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import ServiceCardGrid from '@/components/services/ServiceCardGrid.vue';
import ServiceFaq from '@/components/services/ServiceFaq.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { revealStagger } from '@/lib/reveal';
import { contact } from '@/routes';
import { audience as servicesAudience } from '@/routes/services';
import type { ProjectCard } from '@/types/portfolio';
import type { ServiceCard, ServiceDetail } from '@/types/services';

defineProps<{
    service: ServiceDetail;
    otherServices: ServiceCard[];
    serviceProjects: ProjectCard[];
}>();

/** Columns for a full-width list of cards: three when the items fill whole rows of three, else two. */
function listColumnsClass(count: number): string {
    return count % 3 === 0 ? 'sm:grid-cols-2 lg:grid-cols-3' : 'sm:grid-cols-2';
}

/** Typography for the sanitized rich text of a service. */
const richTextClass = 'space-y-4 leading-relaxed text-ink-soft [&_a]:text-brand [&_a]:underline [&_h2]:font-display [&_h2]:text-2xl [&_h2]:text-ink [&_h3]:font-display [&_h3]:text-xl [&_h3]:text-ink [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6';
</script>

<template>
    <!-- The description and details are sanitized server-side by App\Services\HtmlSanitizer. -->
    <!-- eslint-disable vue/no-v-html -->
    <PublicLayout :title="service.seo_title">
        <PageHero :title="service.title">
            <template #label>
                <Link :href="servicesAudience.url(service.audience.value)" class="hover:text-brand-dark">{{ service.audience.label }}</Link>
            </template>
            <div v-if="service.description" v-reveal="{ delay: 240, fade: true }" class="text-lg [&_a]:text-brand [&_a]:underline" v-html="service.description" />
        </PageHero>

        <section class="mx-auto grid max-w-7xl gap-12 px-6 py-20 lg:grid-cols-12 lg:gap-16 lg:px-8 lg:py-28">
            <div :class="service.image_url || service.price_card ? 'lg:col-span-7' : 'lg:col-span-8 lg:col-start-3'">
                <div v-if="service.details" class="max-w-prose">
                    <SectionHeading v-if="service.details_heading" :heading="service.details_heading" />
                    <div :class="[richTextClass, { 'mt-6': service.details_heading }]" v-html="service.details" />
                </div>

                <Link v-if="!service.price_card" :href="contact.url()" class="btn btn-primary" :class="{ 'mt-10': service.details }"> Plan een kennismaking </Link>
            </div>

            <!-- Image and price card stay in view next to the longer text on large screens. -->
            <div v-if="service.image_url || service.price_card" class="space-y-10 lg:sticky lg:top-28 lg:col-span-5 lg:self-start">
                <ResponsiveImage v-if="service.image_url" :src="service.image_url" :srcset="service.image_srcset" sizes="(min-width: 1024px) 30rem, 100vw" :alt="service.title" class="w-full rounded-sm object-cover shadow-sm" />

                <aside v-if="service.price_card" class="overflow-hidden rounded-sm bg-white shadow-sm" aria-label="Prijs">
                    <div v-if="service.price_card.title || service.price_card.subtitle" class="bg-brand px-6 py-5 text-center text-white">
                        <h2 v-if="service.price_card.title" class="font-display text-3xl">{{ service.price_card.title }}</h2>
                        <p v-if="service.price_card.subtitle" class="mt-1 text-sm">{{ service.price_card.subtitle }}</p>
                    </div>
                    <div class="space-y-6 bg-sand px-6 py-8 text-center">
                        <p v-if="service.price_card.price" class="font-display text-5xl text-ink">{{ service.price_card.price }}</p>
                        <ul v-if="service.price_card.features.length" class="mx-auto max-w-sm divide-y divide-stone text-left">
                            <li v-for="(feature, index) in service.price_card.features" :key="index" class="flex items-center gap-3 py-3 text-ink-soft">
                                <CircleCheck class="size-4 shrink-0 text-brand" aria-hidden="true" />
                                <span>{{ feature }}</span>
                            </li>
                        </ul>
                        <Link :href="contact.url()" class="btn btn-primary"> Plan een kennismaking </Link>
                    </div>
                </aside>
            </div>
        </section>

        <section v-if="service.expectations.length || service.features.length" class="border-t border-stone px-6 py-20 lg:px-8 lg:py-28">
            <div class="mx-auto grid max-w-7xl gap-16" :class="{ 'lg:grid-cols-2': service.expectations.length && service.features.length }">
                <div v-if="service.expectations.length">
                    <SectionHeading label="Zo werk ik" heading="Wat je kunt verwachten" />
                    <ul class="mt-8 grid gap-4" :class="service.features.length ? '' : listColumnsClass(service.expectations.length)">
                        <li v-for="(expectation, index) in service.expectations" :key="index" v-reveal="{ delay: revealStagger(index), fade: true }" class="flex gap-4 rounded-sm bg-sand p-6 text-ink-soft">
                            <CircleCheck class="mt-0.5 size-5 shrink-0 text-brand" aria-hidden="true" />
                            <span>{{ expectation }}</span>
                        </li>
                    </ul>
                </div>

                <div v-if="service.features.length">
                    <SectionHeading label="In het kort" heading="Eigenschappen" />
                    <ul class="mt-8 grid gap-4" :class="service.expectations.length ? '' : listColumnsClass(service.features.length)">
                        <li v-for="(feature, index) in service.features" :key="index" v-reveal="{ delay: revealStagger(index), fade: true }" class="flex gap-4 rounded-sm bg-sand p-6 text-ink-soft">
                            <CircleCheck class="mt-0.5 size-5 shrink-0 text-brand" aria-hidden="true" />
                            <span>{{ feature }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section v-if="serviceProjects.length" class="border-t border-stone px-6 py-20 lg:px-8 lg:py-28">
            <div class="mx-auto max-w-7xl">
                <SectionHeading label="Portfolio" heading="Projecten met deze dienst" class="mb-10" />
                <ProjectCardGrid :projects="serviceProjects" />
            </div>
        </section>

        <ServiceFaq v-if="service.faqs.length" :faqs="service.faqs" />

        <section v-if="otherServices.length" class="bg-sand px-6 py-20 lg:px-8 lg:py-28">
            <div class="mx-auto max-w-7xl">
                <SectionHeading label="Meer diensten" heading="Bekijk ook mijn andere diensten" class="mb-10" />
                <ServiceCardGrid :services="otherServices" :three-columns="otherServices.length === 3" />
            </div>
        </section>
    </PublicLayout>
</template>
