<script setup lang="ts">
defineProps<{
    title: string;
}>();
</script>

<template>
    <section class="bg-sand px-6 py-20 text-center lg:py-24">
        <h1 v-reveal="{ fade: true }" class="font-display text-4xl text-ink md:text-5xl">{{ title }}</h1>
        <div class="mx-auto mt-6 max-w-3xl space-y-4 leading-relaxed text-ink-soft">
            <slot />
        </div>
    </section>
</template>
