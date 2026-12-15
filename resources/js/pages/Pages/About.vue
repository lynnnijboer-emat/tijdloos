<script setup lang="ts">
import ImageTextSection from '@/components/pages/ImageTextSection.vue';
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PageImage } from '@/types/pages';

const portrait: PageImage = {
    src: '/images/pages/over-mij-portret.jpg',
    alt: 'Portret van Mirel Teikotte-Lansink',
    width: 1066,
    height: 1600,
};

const styling: PageImage = {
    src: '/images/pages/afstyling.jpg',
    alt: 'Tijdloos thuis - afstyling',
    width: 1066,
    height: 1600,
};
</script>

<template>
    <PublicLayout title="Over mij">
        <PageHero title="Over mij">
            <p>Is je interieur in de basis goed, maar mis je kleur of sfeer? Twijfel je over de indeling of wil je een bepaalde hoek anders aanpakken?</p>
            <p>In een adviesgesprek van twee uur geef ik je direct toepasbare tips en ideeën. Wil je daarna een 3D-ontwerp of een meubel- en accessoiresplan? Dat kan! Samen maken we jouw interieur compleet.</p>
        </PageHero>

        <ImageTextSection
            label="Over mij"
            heading="Wie ben ik"
            :image="portrait"
        >
            <p>Mijn naam is Mirel Teikotte-Lansink en ik woon samen met mijn man en 3 kinderen in het mooie Manderveen. Mijn passie voor interieur begon al op jonge leeftijd. Als klein meisje was ik niet weg te slaan bij woonprogramma’s en tekende ik eindeloos plattegronden met nieuwe indelingen. Toen mijn ouders een nieuwbouwwoning gingen bouwen, wist ik het zeker: <strong class="text-ink">dit is wat ik wil doen!</strong></p>
            <p>Na mijn studie interieurontwerp heb ik jarenlang ervaring opgedaan in de interieur- en keukenwereld. In 2020 kreeg ik de kans om samen met mijn man onze eigen woning te bouwen. Dit proces gaf me nóg meer inzichten in slim en praktisch ontwerpen, iets wat ik nu graag inzet om anderen te helpen.</p>
            <p>Met mijn creativiteit en praktische blik ontwerp ik interieurs die niet alleen mooi zijn, maar vooral ook goed werken in het dagelijks leven. Of je nu een compleet nieuw ontwerp zoekt of nét dat beetje extra sfeer mist, ik help je graag om van je huis een <strong class="text-ink">tijdloos en functioneel thuis</strong> te maken.</p>
        </ImageTextSection>

        <div class="bg-sand">
            <ImageTextSection
                label="doelgroep"
                heading="Mijn doelgroep"
                :image="styling"
                image-right
            >
                <p>Mijn doelgroep bestaat vooral uit jonge mensen en jonge gezinnen. Wat ik hier zo leuk aan vind, is dat dit perfect aansluit bij mijn eigen thuissituatie. Daardoor kan ik me goed inleven in wat zij nodig hebben en hoe ze willen wonen.</p>
                <p>Ik begrijp welke sfeer en praktische oplossingen belangrijk zijn als je net een nieuw thuis opbouwt, met misschien kinderen of plannen voor de toekomst. Zo kan ik ontwerpen maken die echt bij hen passen en een fijne, persoonlijke leefomgeving creëren.</p>
                <p>Toch werk ik ook graag voor klanten buiten deze groep. Of je nu jong bent of al wat ouder, zakelijk of privé, mijn doel is altijd om een interieur te creëren dat echt bij jou past en waarin je je thuis voelt.</p>
            </ImageTextSection>
        </div>
    </PublicLayout>
</template>
