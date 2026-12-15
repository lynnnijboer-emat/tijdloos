<script setup lang="ts">
import { Download } from 'lucide-vue-next';
import PublicLayout from '@/layouts/PublicLayout.vue';

defineProps<{
    pdfUrl: string | null;
}>();
</script>

<template>
    <PublicLayout title="Magazine">
        <section class="bg-sand px-6 py-20 text-center">
            <p class="font-script text-3xl text-brand">Laat je inspireren</p>
            <h1 class="mt-2 font-display text-4xl text-ink md:text-5xl">Magazine</h1>
        </section>

        <section v-if="pdfUrl" class="mx-auto max-w-5xl px-6 py-16">
            <object
                :data="pdfUrl"
                type="application/pdf"
                class="h-[80vh] min-h-[32rem] w-full rounded-lg border border-stone"
                aria-label="Tijdloos Thuis magazine"
            >
                <p class="p-8 text-center text-ink-soft">
                    Je browser kan het magazine hier niet tonen.
                    <a :href="pdfUrl" class="text-brand underline hover:text-brand-dark">Open het magazine als PDF</a>.
                </p>
            </object>

            <div class="mt-6 text-center">
                <a
                    :href="pdfUrl"
                    download
                    class="inline-flex items-center gap-2 rounded bg-brand px-6 py-3 text-sm font-medium tracking-wide text-white uppercase transition hover:bg-brand-dark"
                >
                    <Download class="size-4" />
                    Download het magazine
                </a>
            </div>
        </section>

        <section v-else class="mx-auto max-w-3xl px-6 py-24 text-center">
            <h2 class="font-display text-3xl text-ink">Binnenkort</h2>
            <p class="mt-4 text-ink-soft">Ons magazine is binnenkort hier te bekijken. Kom snel terug!</p>
        </section>
    </PublicLayout>
</template>
