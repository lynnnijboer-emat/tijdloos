<script setup lang="ts">
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

type Partner = {
    name: string;
    logo_url: string;
    url: string | null;
};

defineProps<{
    partners: Partner[];
}>();
</script>

<template>
    <PublicLayout title="Partners">
        <PageHero label="Samen sterk" title="Partners">
            <p>Ik werk graag samen met een select aantal betrouwbare partners om een compleet plaatje aan te bieden. Door deze samenwerking kan ik ervoor zorgen dat je voor iedere fase van je project bij mij terecht kunt. Van het ontwerp tot de uitvoering, alles kan onder één dak geregeld worden. Zo zorgen we samen voor een perfect resultaat, waarbij je als klant volledig ontzorgd wordt.</p>
        </PageHero>

        <section class="mx-auto max-w-7xl px-6 py-20 lg:px-8 lg:py-28">
            <ul v-if="partners.length" class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-4">
                <li v-for="partner in partners" :key="partner.logo_url">
                    <component :is="partner.url ? 'a' : 'div'" :href="partner.url ?? undefined" :target="partner.url ? '_blank' : undefined" :rel="partner.url ? 'noopener noreferrer' : undefined" class="flex h-36 items-center justify-center border border-stone bg-white p-6 transition-colors duration-(--duration-hover) ease-soft" :class="{ 'hover:border-brand focus-visible:border-brand': partner.url }">
                        <img :src="partner.logo_url" :alt="partner.name" class="max-h-full max-w-full object-contain" loading="lazy" />
                    </component>
                </li>
            </ul>
            <p v-else class="text-center text-ink-soft">Binnenkort vind je hier mijn partners.</p>
        </section>
    </PublicLayout>
</template>
