<script setup lang="ts">
import { Download } from 'lucide-vue-next';
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    pdfUrl: string | null;
}>();
</script>

<template>
    <PublicLayout title="Magazine">
        <PageHero label="Laat je inspireren" title="Magazine" />

        <section v-if="pdfUrl" class="mx-auto max-w-5xl px-6 py-20 lg:py-28">
            <object :data="pdfUrl" type="application/pdf" class="h-[80vh] min-h-[32rem] w-full border border-stone" aria-label="Tijdloos Thuis magazine">
                <p class="p-8 text-center text-ink-soft">
                    Je browser kan het magazine hier niet tonen.
                    <a :href="pdfUrl" class="text-brand underline hover:text-brand-dark">Open het magazine als PDF</a>.
                </p>
            </object>

            <div class="mt-6 text-center">
                <a :href="pdfUrl" download class="btn btn-primary">
                    <Download class="size-4" aria-hidden="true" />
                    Download het magazine
                </a>
            </div>
        </section>

        <section v-else class="mx-auto max-w-3xl px-6 py-24 text-center">
            <h2 class="font-display text-3xl text-ink">Binnenkort</h2>
            <p class="mt-4 text-ink-soft">Mijn magazine is binnenkort hier te bekijken. Kom snel terug!</p>
        </section>
    </PublicLayout>
</template>
