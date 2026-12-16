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
        description: 'We starten met een vrijblijvend kennismakingsgesprek. Hierin bespreken we jouw woonwensen, ideeën en vragen. We kijken samen wat jij nodig hebt en hoe ik je daarbij kan helpen.',
    },
    {
        title: 'Schetsfase',
        description: 'In deze fase werk ik meerdere 2D-indelingen en ideeën voor je uit. Zo kun je goed vergelijken en ontdekken wat écht bij je past. We kiezen samen het beste plan als basis voor het vervolg.',
    },
    {
        title: 'Definitief ontwerp',
        description: 'In deze fase maken we het ontwerp echt af. Het gekozen ontwerp werk ik volledig uit, tot in de details. Denk aan kleuren, materialen, meubels en verlichting. Je krijgt een compleet plan dat helemaal klaar is om uitgevoerd te worden.',
    },
    {
        title: 'Begeleiding',
        description: 'Wil je dat ik je help bij de uitvoering? Dan denk ik graag met je mee. Ik vraag offertes op, overleg met leveranciers en geef advies bij keuzes. Zo houd jij het overzicht en wordt jouw ontwerp ook écht goed uitgevoerd.',
    },
];
</script>

<template>
    <PublicLayout title="Werkwijze particulier">
        <PageHero label="Particulier" title="Mijn werkwijze">
            <p>Kies je voor een totaaladvies voor je woning? Dan werken we jouw plan samen uit in een paar overzichtelijke fases, van het eerste gesprek tot de uitvoering. Hieronder lees je per stap wat je kunt verwachten. Wil je liever alleen bepaalde onderdelen afnemen? Dat kan natuurlijk ook!</p>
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
