<script setup lang="ts">
// Minimal stub of the public layout; the real implementation lives in ticket #2.
import { Head } from '@inertiajs/vue3';

defineProps<{
    title?: string;
}>();
</script>

<template>
    <div class="text-ink flex min-h-screen flex-col bg-white font-sans">
        <Head v-if="title" :title="title" />
        <main class="flex-1">
            <slot />
        </main>
    </div>
</template>
