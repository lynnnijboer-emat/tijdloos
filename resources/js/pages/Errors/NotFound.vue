<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact, home } from '@/routes';
import { index as portfolioIndex } from '@/routes/portfolio';

defineProps<{
    title: string;
}>();
</script>

<template>
    <PublicLayout :title="title">
        <PageHero :title="title">
            <p>Deze pagina bestaat niet (meer). Misschien is de link verouderd of zit er een typfout in het adres.</p>
            <p>Kijk gerust verder via een van deze pagina's:</p>
            <ul class="flex flex-wrap justify-center gap-4 pt-4">
                <li>
                    <Link :href="home.url()" class="inline-flex items-center rounded-full bg-brand px-8 py-3 text-sm font-semibold tracking-wide text-white transition-colors duration-(--duration-hover) ease-soft hover:bg-brand-dark focus-visible:bg-brand-dark"> Naar de homepage </Link>
                </li>
                <li>
                    <Link :href="portfolioIndex.url()" class="inline-flex items-center rounded-full border border-brand px-8 py-3 text-sm font-semibold tracking-wide text-brand transition-colors duration-(--duration-hover) ease-soft hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white"> Bekijk het portfolio </Link>
                </li>
                <li>
                    <Link :href="contact.url()" class="inline-flex items-center rounded-full border border-brand px-8 py-3 text-sm font-semibold tracking-wide text-brand transition-colors duration-(--duration-hover) ease-soft hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white"> Neem contact op </Link>
                </li>
            </ul>
        </PageHero>
    </PublicLayout>
</template>
