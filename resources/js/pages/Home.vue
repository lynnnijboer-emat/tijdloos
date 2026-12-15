<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

type ServiceCard = {
    title: string;
    slug: string;
};

type ProjectCategory = {
    name: string;
    slug: string;
};

type ProjectCard = {
    title: string;
    slug: string;
    cover_image_url: string | null;
    categories: ProjectCategory[];
};

defineProps<{
    services: ServiceCard[];
    projects: ProjectCard[];
}>();
</script>

<template>
    <PublicLayout>
        <!-- Hero -->
        <section class="bg-ink relative isolate flex min-h-[80vh] items-end overflow-hidden">
            <img
                src="/images/home/hero.jpg"
                alt=""
                class="absolute inset-0 -z-10 size-full object-cover"
            />
            <div class="absolute inset-0 -z-10 bg-black/55" />
            <div class="mx-auto flex w-full max-w-7xl flex-col gap-8 px-6 pt-40 pb-20 md:flex-row md:items-end md:justify-between lg:px-8">
                <h1 class="font-display max-w-3xl text-4xl leading-tight text-white sm:text-5xl lg:text-6xl">Creatieve interieurs met een praktische twist</h1>
                <Link href="/contact" class="bg-brand hover:bg-brand-dark inline-flex shrink-0 items-center self-start rounded-full px-8 py-3 text-sm font-semibold tracking-wide text-white transition md:self-auto"> Plan een kennismaking </Link>
            </div>
        </section>

        <!-- Intro -->
        <section class="bg-sand">
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-6 py-20 md:grid-cols-2 lg:px-8 lg:py-28">
                <img
                    src="/images/home/over-mij.jpg"
                    alt="Mirel"
                    width="768"
                    height="1024"
                    loading="lazy"
                    class="mx-auto w-full max-w-md rounded-sm object-cover shadow-sm"
                />
                <div class="text-ink-soft">
                    <p class="font-script text-brand text-3xl">Over mij</p>
                    <h2 class="font-display text-ink mt-2 text-3xl sm:text-4xl">Hey, leuk dat je er bent!</h2>
                    <div class="mt-6 space-y-4 leading-relaxed">
                        <p>Ben jij op zoek naar een nieuw interieur of het perfecte meubelstuk?</p>
                        <p>Of je nu particulier bent of als interieurbouwer een doordacht ontwerp nodig hebt, ik help je graag!</p>
                        <p>Met een combinatie van creativiteit en functionaliteit zorg ik voor een interieur dat niet alleen mooi is, maar ook praktisch en passend bij jouw wensen. Van kleuradvies tot maatwerkoplossingen, altijd met oog voor detail en een nuchtere blik.</p>
                        <p>Ben je benieuwd wat ik voor je kan betekenen? Neem gerust contact op!</p>
                    </div>
                    <a href="/over-mij" class="border-brand text-brand hover:bg-brand mt-8 inline-flex items-center rounded-full border px-8 py-3 text-sm font-semibold tracking-wide transition hover:text-white"> Meer over mij </a>
                </div>
            </div>
        </section>

        <!-- Diensten -->
        <section class="bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <p class="font-script text-brand text-3xl">diensten</p>
                <h2 class="font-display text-ink mt-2 text-3xl sm:text-4xl">Mijn diensten</h2>

                <ul v-if="services.length > 0" class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="service in services" :key="service.slug">
                        <Link :href="`/dienst/${service.slug}`" class="group border-stone text-ink hover:border-brand hover:text-brand flex h-full items-center justify-between gap-4 border px-6 py-5 text-lg transition">
                            <span>{{ service.title }}</span>
                            <span aria-hidden="true" class="transition group-hover:translate-x-1"> &rarr; </span>
                        </Link>
                    </li>
                </ul>

                <Link href="/diensten" class="bg-brand hover:bg-brand-dark mt-10 inline-flex items-center rounded-full px-8 py-3 text-sm font-semibold tracking-wide text-white transition"> Bekijk alle diensten </Link>
            </div>
        </section>

        <!-- Inspiratie -->
        <section v-if="projects.length > 0" class="bg-sand">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
                <h2 class="font-display text-ink text-3xl sm:text-4xl">Inspiratie begint hier</h2>

                <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="project in projects" :key="project.slug">
                        <Link :href="`/portfolio/${project.slug}`" class="group block">
                            <div class="bg-stone aspect-[4/3] overflow-hidden">
                                <img
                                    v-if="project.cover_image_url"
                                    :src="project.cover_image_url"
                                    :alt="project.title"
                                    loading="lazy"
                                    class="size-full object-cover transition duration-500 group-hover:scale-105"
                                />
                            </div>
                            <h3 class="text-ink group-hover:text-brand mt-4 text-lg font-semibold">
                                {{ project.title }}
                            </h3>
                            <ul v-if="project.categories.length > 0" class="mt-2 flex flex-wrap gap-2">
                                <li
                                    v-for="category in project.categories"
                                    :key="category.slug"
                                    class="text-ink-soft rounded-full bg-white px-3 py-1 text-xs"
                                >
                                    {{ category.name }}
                                </li>
                            </ul>
                        </Link>
                    </li>
                </ul>

                <Link href="/portfolio" class="border-brand text-brand hover:bg-brand mt-10 inline-flex items-center rounded-full border px-8 py-3 text-sm font-semibold tracking-wide transition hover:text-white"> Bekijk het portfolio </Link>
            </div>
        </section>

        <!-- Contact call-to-action -->
        <section class="bg-brand text-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-6 py-20 md:flex-row md:items-center md:justify-between lg:px-8">
                <div class="max-w-2xl">
                    <h2 class="font-display text-3xl sm:text-4xl">Neem die stap!</h2>
                    <p class="mt-4 leading-relaxed text-white/85">Met een combinatie van creativiteit en functionaliteit zorg ik voor een interieur dat niet alleen mooi is, maar ook praktisch en passend bij jouw wensen. Van kleuradvies tot maatwerkoplossingen, altijd met oog voor detail en een nuchtere blik.</p>
                </div>
                <Link href="/contact" class="text-brand hover:bg-sand inline-flex shrink-0 items-center self-start rounded-full bg-white px-8 py-3 text-sm font-semibold tracking-wide transition md:self-auto"> Neem contact op </Link>
            </div>
        </section>
    </PublicLayout>
</template>
