<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

const currentYear = new Date().getFullYear();
</script>

<template>
    <Head title="Welkom" />
    <div class="flex min-h-screen flex-col items-center justify-center bg-white">
        <img
            src="/images/elektramat-logo.svg"
            alt="Elektramat"
            class="w-full max-w-[280px]"
        />
        <a
            href="https://www.elektramat.nl"
            rel="noopener noreferrer"
            class="mt-6 text-sm text-gray-400 hover:text-gray-500"
        > www.elektramat.nl </a>

        <footer class="fixed bottom-0 w-full p-4 text-center text-xs text-gray-400">&copy; {{ currentYear }} Elektramat</footer>
    </div>
</template>
