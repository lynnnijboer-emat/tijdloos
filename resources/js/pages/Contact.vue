<script setup lang="ts">
import ContactForm from '@/components/ContactForm.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
</script>

<template>
    <PublicLayout title="Contact">
        <section class="mx-auto max-w-3xl px-6 py-20 lg:py-28">
            <p class="font-script text-3xl text-brand">Kennismaken?</p>
            <h1 class="mt-2 font-display text-4xl text-ink sm:text-5xl">Neem contact op</h1>
            <p class="mt-6 leading-relaxed text-ink-soft">Heb je een vraag of wil je een kennismaking plannen? Laat hieronder een bericht achter, dan neem ik zo snel mogelijk contact met je op.</p>

            <div class="mt-12">
                <ContactForm />
            </div>
        </section>
    </PublicLayout>
</template>
