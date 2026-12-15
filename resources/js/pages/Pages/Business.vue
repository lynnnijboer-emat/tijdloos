<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ImageTextSection from '@/components/pages/ImageTextSection.vue';
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { contact } from '@/routes';
import { business as processBusiness } from '@/routes/pages/process';
import { audience as servicesAudience } from '@/routes/services';
import type { PageImage } from '@/types/pages';

const office: PageImage = {
    src: '/images/pages/zakelijk-kantoor.jpg',
    alt: 'Kantoorontwerp schildersbedrijf Nijhuis & Appels schilderwerken',
    width: 1200,
    height: 1600,
};

const officeDetail: PageImage = {
    src: '/images/pages/zakelijk-kantoor-detail.jpg',
    alt: 'Kantoorontwerp schildersbedrijf Nijhuis & Appels schilderwerken',
    width: 1158,
    height: 1600,
};
</script>

<template>
    <PublicLayout title="Zakelijk">
        <PageHero title="Zakelijk">
            <p>Wil je een werk- of praktijkruimte die niet alleen functioneel is, maar ook uitstraalt wie je bent? Als interieurontwerper help ik bedrijven, praktijken en ondernemers om van hun ruimte een plek te maken waar klanten, patiënten of medewerkers zich prettig voelen — en die net zo professioneel oogt als jouw dienstverlening zelf.</p>
        </PageHero>

        <ImageTextSection
            label="zakelijk"
            heading="Meer dan alleen inrichten"
            :image="office"
        >
            <p>Of het nu gaat om een kantoor, praktijkruimte, wachtruimte of winkel: ik help je met een indeling, kleur- en materiaalgebruik en inrichtingsplan die praktisch zijn én je merk laten zien. Van adviesgesprek tot compleet 3D-ontwerp.</p>
            <p>
                Benieuwd hoe dit proces eruitziet? Bekijk mijn
                <Link :href="processBusiness.url()" class="text-brand underline underline-offset-4 hover:text-brand-dark">werkwijze</Link>
                of ontdek mijn
                <Link :href="servicesAudience.url('zakelijk')" class="text-brand underline underline-offset-4 hover:text-brand-dark">pakketten</Link>.
            </p>
        </ImageTextSection>

        <div class="bg-sand">
            <ImageTextSection
                label="aan de slag"
                heading="Samen naar een professionele, tijdloze ruimte"
                :image="officeDetail"
                image-right
            >
                <p>Ik werk voor uiteenlopende zakelijke klanten, van zzp’ers en praktijken tot kantoren. Ongeacht de branche: we beginnen altijd met een vrijblijvend kennismakingsgesprek, waarin we kijken wat jouw bedrijf nodig heeft.</p>
                <Link :href="contact.url()" class="mt-4 inline-flex items-center rounded-full bg-brand px-8 py-3 text-sm font-semibold tracking-wide text-white transition hover:bg-brand-dark"> Plan een kennismaking </Link>
            </ImageTextSection>
        </div>
    </PublicLayout>
</template>
