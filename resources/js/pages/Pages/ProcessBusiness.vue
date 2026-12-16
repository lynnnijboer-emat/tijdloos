<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PageHero from '@/components/pages/PageHero.vue';
import ProcessSteps from '@/components/pages/ProcessSteps.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { audience as servicesAudience } from '@/routes/services';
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
            <p>Voor een kantoor, winkel, praktijk of horecazaak werk ik het interieur uit in vaste fases: van de intake over wensen, budget en uitstraling tot een definitief ontwerp met maatwerkmeubilair. Zo weet je bij elke stap waar je aan toe bent. Heb je alleen hulp nodig bij een deel van het traject? Ook dat kan.</p>
            <p>
                Benieuwd wat ik voor jouw bedrijf kan doen? Bekijk mijn
                <Link :href="servicesAudience.url('zakelijk')" class="text-brand underline underline-offset-4 hover:text-brand-dark">diensten</Link>.
            </p>
        </PageHero>

        <section class="px-6 py-20 lg:px-8 lg:py-28">
            <ProcessSteps :steps="steps" />
        </section>
    </PublicLayout>
</template>
