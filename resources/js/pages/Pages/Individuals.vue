<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ImageTextSection from '@/components/pages/ImageTextSection.vue';
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact } from '@/routes';
import { individuals as processIndividuals } from '@/routes/pages/process';
import { audience as servicesAudience } from '@/routes/services';
import type { PageImage } from '@/types/pages';

const styling: PageImage = {
    src: '/images/pages/afstyling.jpg',
    alt: 'Tijdloos thuis - afstyling',
    width: 1066,
    height: 1600,
};

const kitchen: PageImage = {
    src: '/images/pages/particulier-keuken.jpg',
    alt: 'Maatwerk keuken met hoge kastenwand in nieuwbouwwoning in Ootmarsum',
    width: 1204,
    height: 1600,
};
</script>

<template>
    <PublicLayout title="Particulier">
        <PageHero title="Particulier">
            <p>Sta je op het punt om te verhuizen, net klaar met (ver)bouwen, of wil je gewoon dat jouw huis eindelijk aanvoelt als thuis? Als interieurontwerper help ik particulieren om van hun woning een tijdloze en functionele plek te maken — een interieur dat past bij jouw stijl én bij hoe je écht leeft.</p>
        </PageHero>

        <ImageTextSection
            label="Voor jou"
            heading="Een interieur dat écht bij je past"
            :image="styling"
        >
            <p>Sta je op het punt om te verhuizen, net klaar met (ver)bouwen, of mis je gewoon dat beetje extra sfeer in huis? Ik help je met direct toepasbare tips, een compleet 3D-ontwerp of een meubel- en accessoiresplan — helemaal afgestemd op jouw woning en jouw gezin.</p>
            <p>
                Benieuwd hoe dit proces eruitziet? Bekijk mijn
                <Link :href="processIndividuals.url()" class="text-brand underline underline-offset-4 hover:text-brand-dark">werkwijze</Link>
                of ontdek mijn
                <Link :href="servicesAudience.url('particulier')" class="text-brand underline underline-offset-4 hover:text-brand-dark">pakketten</Link>.
            </p>
        </ImageTextSection>

        <div class="bg-sand">
            <ImageTextSection
                label="Aan de slag"
                heading="Samen naar een tijdloos thuis"
                :image="kitchen"
                image-right
            >
                <p>Ik werk vooral veel voor jonge mensen en jonge gezinnen, maar help net zo graag iedereen die op zoek is naar een interieur dat écht bij hen past. We beginnen altijd met een vrijblijvend kennismakingsgesprek, waarin we kijken wat jij nodig hebt.</p>
                <Link :href="contact.url()" class="mt-4 inline-flex items-center rounded-full bg-brand px-8 py-3 text-sm font-semibold tracking-wide text-white transition hover:bg-brand-dark"> Plan een kennismaking </Link>
            </ImageTextSection>
        </div>
    </PublicLayout>
</template>
