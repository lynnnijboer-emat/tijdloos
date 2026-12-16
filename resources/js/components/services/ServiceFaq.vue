<script setup lang="ts">
/**
 * "Veelgestelde vragen" on a service page: a native <details>/<summary> accordion, so it works with the
 * keyboard and screen readers without JavaScript. The matching FAQPage JSON-LD is rendered server-side.
 */
import { ChevronDown } from 'lucide-vue-next';
import SectionHeading from '@/components/pages/SectionHeading.vue';
import type { ServiceFaq } from '@/types/services';

defineProps<{
    faqs: ServiceFaq[];
}>();
</script>

<template>
    <section class="border-t border-stone px-6 py-20 lg:px-8 lg:py-28" aria-label="Veelgestelde vragen">
        <div class="mx-auto max-w-3xl">
            <SectionHeading
                label="Goed om te weten"
                heading="Veelgestelde vragen"
                class="mb-10"
            />
            <div class="divide-y divide-stone border-y border-stone">
                <details
                    v-for="(faq, index) in faqs"
                    :key="index"
                    class="group"
                >
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-display text-xl text-ink transition-colors duration-(--duration-hover) ease-soft hover:text-brand motion-reduce:transition-none [&::-webkit-details-marker]:hidden">
                        <span>{{ faq.question }}</span>
                        <ChevronDown class="size-5 shrink-0 text-brand transition-transform duration-200 ease-soft group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true" />
                    </summary>
                    <p class="pb-6 leading-relaxed whitespace-pre-line text-ink-soft">{{ faq.answer }}</p>
                </details>
            </div>
        </div>
    </section>
</template>
