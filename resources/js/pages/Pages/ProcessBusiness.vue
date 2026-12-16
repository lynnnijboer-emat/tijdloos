<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PageHero from '@/components/pages/PageHero.vue';
import ProcessSteps from '@/components/pages/ProcessSteps.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { index as servicesIndex } from '@/routes/services';
import type { ProcessStep } from '@/types/pages';

const steps: ProcessStep[] = [
    {
        title: 'Kennismakingsgesprek',
        description: 'Een eerste gesprek waarin we kennismaken, de wensen en behoeften bespreken en de mogelijkheden voor de ruimte in kaart brengen.',
    },
    {
        title: 'Intake',
        description: 'In kaart brengen van de wensen en eisen, gebruikersbehoeften, het beschikbare budget en de gewenste uitstraling en beleving.',
    },
    {
        title: 'Schetsontwerp',
        description: 'Een eerste vertaling van de wensen naar de ruimte, met een conceptpresentatie, eerste plattegrond, moodboard en vlekkenplan waarin de functies en routing worden bepaald.',
    },
    {
        title: 'Voorlopig ontwerp',
        description: 'De verdere uitwerking van het schetsontwerp met een definitieve plattegrond, wandenplan, 3D-ontwerp en materialenplan tijdens de eindpresentatie.',
    },
    {
        title: 'Definitief ontwerp',
        description: 'Het volledig uitgewerkte interieurplan, inclusief definitieve tekeningen en maatwerkmeubilair.',
    },
];
</script>

<template>
    <PublicLayout title="Werkwijze zakelijk">
        <PageHero label="Zakelijk" title="Mijn werkwijze">
            <p>Wanneer je kiest voor een totaaladvies, wordt het plan uitgewerkt in verschillende fases. Deze fases worden hieronder stap voor stap toegelicht. Wil je liever alleen bepaalde onderdelen van een totaaladvies afnemen? Dat kan natuurlijk ook!</p>
            <p>
                Voor het basisadvies geldt een andere aanpak, die je kunt terugvinden op de
                <Link :href="servicesIndex.url()" class="text-brand underline underline-offset-4 hover:text-brand-dark">dienstenpagina</Link>.
            </p>
        </PageHero>

        <section class="px-6 py-20 lg:px-8 lg:py-28">
            <ProcessSteps :steps="steps" />
        </section>
    </PublicLayout>
</template>
