<script setup lang="ts">
import { ChevronsLeftRight } from 'lucide-vue-next';
import { ref } from 'vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';

export type ComparisonImage = {
    url: string;
    srcset: string;
};

export type ProjectComparison = {
    id: number;
    caption: string | null;
    before: ComparisonImage;
    after: ComparisonImage;
};

const props = defineProps<{
    comparison: ProjectComparison;
}>();

/** How far the "before" photo reaches from the left, in percent. */
const position = ref(50);

const sizes = '(min-width: 1024px) 40rem, 100vw';
const label = props.comparison.caption ? `Voor en na: ${props.comparison.caption}` : 'Voor en na';
</script>

<template>
    <figure>
        <!--
            The "after" photo fills the frame; the "before" photo sits on top and is clipped at the slider position.
            A transparent native range input covers the frame, so dragging, tapping and the arrow keys all work.
        -->
        <div class="relative aspect-[4/3] overflow-hidden bg-stone select-none">
            <ResponsiveImage :src="comparison.after.url" :srcset="comparison.after.srcset" :sizes="sizes" alt="" class="absolute inset-0 size-full object-cover" />
            <div class="absolute inset-0" :style="{ clipPath: `inset(0 ${100 - position}% 0 0)` }">
                <ResponsiveImage :src="comparison.before.url" :srcset="comparison.before.srcset" :sizes="sizes" alt="" class="size-full object-cover" />
            </div>

            <span class="pointer-events-none absolute top-4 left-4 rounded-full bg-ink/70 px-3 py-1 text-xs font-semibold tracking-wide text-white uppercase" aria-hidden="true">Voor</span>
            <span class="pointer-events-none absolute top-4 right-4 rounded-full bg-white/85 px-3 py-1 text-xs font-semibold tracking-wide text-ink uppercase" aria-hidden="true">Na</span>

            <input v-model.number="position" type="range" min="0" max="100" step="1" class="peer absolute inset-0 z-10 size-full cursor-ew-resize opacity-0" :aria-label="label" :aria-valuetext="`${position}% voor, ${100 - position}% na`" />

            <div class="pointer-events-none absolute inset-y-0 w-0.5 -translate-x-1/2 bg-white shadow-[0_0_6px_rgb(0_0_0/0.35)] peer-focus-visible:*:ring-2 peer-focus-visible:*:ring-brand peer-focus-visible:*:ring-offset-2" :style="{ left: `${position}%` }" aria-hidden="true">
                <span class="absolute top-1/2 left-1/2 flex size-11 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-ink shadow-md">
                    <ChevronsLeftRight class="size-5" />
                </span>
            </div>
        </div>
        <figcaption v-if="comparison.caption" class="mt-3 text-sm text-ink-soft">{{ comparison.caption }}</figcaption>
    </figure>
</template>
