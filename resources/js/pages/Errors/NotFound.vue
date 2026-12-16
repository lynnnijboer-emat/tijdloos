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
        <PageHero label="Oeps" :title="title">
            <p>Deze pagina bestaat niet (meer). Misschien is de link verouderd of zit er een typfout in het adres.</p>
            <p>Kijk gerust verder via een van deze pagina's:</p>
            <ul class="flex flex-wrap justify-center gap-4 pt-4">
                <li>
                    <Link :href="home.url()" class="btn btn-primary"> Naar de homepage </Link>
                </li>
                <li>
                    <Link :href="portfolioIndex.url()" class="btn btn-outline"> Bekijk het portfolio </Link>
                </li>
                <li>
                    <Link :href="contact.url()" class="btn btn-outline"> Neem contact op </Link>
                </li>
            </ul>
        </PageHero>
    </PublicLayout>
</template>
