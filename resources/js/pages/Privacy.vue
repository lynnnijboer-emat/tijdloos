<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';

const contactEmail = 'info@tijdloosthuis.nl';
</script>

<template>
    <PublicLayout title="Privacyverklaring">
        <article class="mx-auto max-w-3xl px-6 py-16 sm:py-24">
            <p role="note" class="mb-10 rounded border-l-4 border-brand bg-sand/40 p-4 text-sm text-ink"><strong>Concept:</strong> deze privacyverklaring is een eerste opzet en moet nog door Tijdloos Thuis worden gecontroleerd en aangevuld (onder andere bedrijfsgegevens en bewaartermijnen).</p>

            <h1 class="font-display text-4xl text-brand">Privacyverklaring</h1>
            <p class="mt-4 text-ink-soft">Tijdloos Thuis gaat zorgvuldig om met je persoonsgegevens. In deze verklaring lees je welke gegevens ik verwerk, waarom, en welke rechten je hebt.</p>

            <div class="mt-10 space-y-8 text-ink-soft [&_h2]:font-display [&_h2]:text-2xl [&_h2]:text-ink [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-5">
                <section>
                    <h2>Wie is verantwoordelijk?</h2>
                    <p>
                        Tijdloos Thuis is verantwoordelijk voor de verwerking van persoonsgegevens zoals beschreven in deze verklaring. Je bereikt mij via
                        <a :href="`mailto:${contactEmail}`" class="text-brand underline underline-offset-2">{{ contactEmail }}</a>.
                    </p>
                </section>

                <section>
                    <h2>Welke gegevens verwerk ik?</h2>
                    <ul>
                        <li>Gegevens die je zelf invult of stuurt, zoals je naam, e-mailadres, telefoonnummer en je bericht (via het contactformulier, e-mail of WhatsApp).</li>
                        <li>Gegevens over je project of woning die je deelt voor een advies of ontwerp.</li>
                        <li>Alleen als je daarvoor toestemming geeft: gegevens over je websitebezoek via analytische cookies van Google.</li>
                    </ul>
                </section>

                <section>
                    <h2>Waarvoor gebruik ik je gegevens?</h2>
                    <ul>
                        <li>Om je vraag te beantwoorden en contact met je te houden.</li>
                        <li>Om een offerte, advies of ontwerp te maken en de opdracht uit te voeren.</li>
                        <li>Om te voldoen aan wettelijke verplichtingen, zoals de belastingadministratie.</li>
                        <li>Met jouw toestemming: om te zien hoe de website wordt gebruikt en deze te verbeteren.</li>
                    </ul>
                </section>

                <section>
                    <h2>Cookies</h2>
                    <p>Deze website plaatst geen analytische of trackingcookies zonder jouw toestemming. Als analytische cookies worden gebruikt, vraag ik eerst om toestemming en kun je die keuze altijd wijzigen via "Cookie-instellingen" onderaan de pagina. Je keuze wordt in je eigen browser bewaard.</p>
                </section>

                <section>
                    <h2>WhatsApp</h2>
                    <p>Via de WhatsApp-knop kun je mij een bericht sturen. WhatsApp is een dienst van Meta; op het gebruik daarvan is ook de privacyverklaring van WhatsApp van toepassing. De knop zelf plaatst geen cookies op deze website.</p>
                </section>

                <section>
                    <h2>Delen met anderen</h2>
                    <p>Ik verkoop je gegevens niet. Ik deel ze alleen met partijen die nodig zijn om mijn diensten te leveren (zoals hosting en e-mail) of als de wet dat verplicht.</p>
                </section>

                <section>
                    <h2>Hoe lang bewaar ik je gegevens?</h2>
                    <p>Ik bewaar je gegevens niet langer dan nodig voor het doel waarvoor ze zijn verzameld, of zo lang als de wet voorschrijft.</p>
                </section>

                <section>
                    <h2>Jouw rechten</h2>
                    <p>
                        Je hebt het recht om je gegevens in te zien, te laten corrigeren of verwijderen, en om bezwaar te maken tegen de verwerking. Stuur hiervoor een e-mail naar
                        <a :href="`mailto:${contactEmail}`" class="text-brand underline underline-offset-2">{{ contactEmail }}</a>. Heb je een klacht? Dan kun je die ook indienen bij de Autoriteit Persoonsgegevens.
                    </p>
                </section>
            </div>
        </article>
    </PublicLayout>
</template>
