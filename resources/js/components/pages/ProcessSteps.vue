<script setup lang="ts">
import { revealStagger } from '@/lib/reveal';
import type { ProcessStep } from '@/types/pages';

defineProps<{
    steps: ProcessStep[];
}>();
</script>

<template>
    <ol class="relative mx-auto max-w-3xl space-y-12 before:absolute before:top-6 before:bottom-6 before:left-6 before:w-px before:bg-stone">
        <li
            v-for="(step, index) in steps"
            :key="index"
            v-reveal="{ delay: revealStagger(index), fade: true }"
            class="relative flex gap-6"
        >
            <span aria-hidden="true" class="relative flex size-12 shrink-0 items-center justify-center rounded-full bg-brand font-display text-lg text-white">
                {{ index + 1 }}
            </span>
            <div class="pt-2">
                <h2 class="font-display text-2xl text-ink">
                    <span class="sr-only">Stap {{ index + 1 }}: </span>{{ step.title }}
                </h2>
                <p class="mt-3 leading-relaxed text-ink-soft">{{ step.description }}</p>
            </div>
        </li>
    </ol>
</template>
