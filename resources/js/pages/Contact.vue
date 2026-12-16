<script setup lang="ts">
import ContactForm from '@/components/ContactForm.vue';
import PageHero from '@/components/pages/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
</script>

<template>
    <PublicLayout title="Contact">
        <PageHero label="Kennismaken?" title="Neem contact op">
            <p>Heb je een vraag of wil je een kennismaking plannen? Laat hieronder een bericht achter, dan neem ik zo snel mogelijk contact met je op.</p>
        </PageHero>

        <section class="mx-auto max-w-3xl px-6 py-20 lg:py-28">
            <ContactForm />
        </section>
    </PublicLayout>
</template>
