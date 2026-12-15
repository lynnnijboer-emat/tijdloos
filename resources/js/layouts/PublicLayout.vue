<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    title?: string;
}>();
</script>

<template>
    <div class="text-ink min-h-screen bg-white font-sans">
        <Head v-if="title" :title="title" />
        <main>
            <slot />
        </main>
    </div>
</template>
