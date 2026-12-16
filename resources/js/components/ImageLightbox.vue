<script setup lang="ts">
import { ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ResponsiveImage from '@/components/ResponsiveImage.vue';
import { fade, fadeScale, instantWhen } from '@/lib/transitions';

export type LightboxImage = {
    id: number;
    url: string;
    srcset: string;
    alt: string;
};

const props = defineProps<{
    images: LightboxImage[];
    label: string;
}>();

const activeIndex = defineModel<number | null>('index', { required: true });

const dialog = ref<HTMLElement | null>(null);
const closeButton = ref<HTMLButtonElement | null>(null);
let previouslyFocused: HTMLElement | null = null;
/** Escape closes the lightbox at once, without its fade-out. */
const isClosingInstantly = ref(false);
let previousBodyOverflow = '';

const activeImage = computed<LightboxImage | null>(() => (activeIndex.value === null ? null : (props.images[activeIndex.value] ?? null)));
const hasMultiple = computed(() => props.images.length > 1);

function close(): void {
    activeIndex.value = null;
}

function show(offset: number): void {
    if (activeIndex.value === null || props.images.length === 0) {
        return;
    }

    const count = props.images.length;
    activeIndex.value = (activeIndex.value + offset + count) % count;
}

function focusableElements(): HTMLElement[] {
    return Array.from(dialog.value?.querySelectorAll<HTMLElement>('button:not([disabled])') ?? []);
}

function onKeydown(event: KeyboardEvent): void {
    switch (event.key) {
        case 'Escape':
            event.preventDefault();
            isClosingInstantly.value = true;
            close();
            break;
        case 'ArrowLeft':
            event.preventDefault();
            show(-1);
            break;
        case 'ArrowRight':
            event.preventDefault();
            show(1);
            break;
        case 'Tab': {
            const focusable = focusableElements();
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (!first || !last) {
                event.preventDefault();

                return;
            }

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }

            break;
        }
    }
}

watch(
    () => activeIndex.value !== null,
    async (isOpen) => {
        if (isOpen) {
            isClosingInstantly.value = false;
            previouslyFocused = document.activeElement as HTMLElement | null;
            previousBodyOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            await nextTick();
            closeButton.value?.focus();

            return;
        }

        document.body.style.overflow = previousBodyOverflow;
        previouslyFocused?.focus();
        previouslyFocused = null;
    },
);

/**
 * The teleport to <body> only renders in the browser: during SSR its content cannot be placed in
 * <body>, so hydrating it would mismatch with the page markup there. The lightbox starts closed.
 */
const isMounted = ref(false);

onMounted(() => {
    isMounted.value = true;
});

onBeforeUnmount(() => {
    if (activeIndex.value !== null) {
        document.body.style.overflow = previousBodyOverflow;
    }
});
</script>

<template>
    <Teleport v-if="isMounted" to="body">
        <Transition v-bind="instantWhen(fade, isClosingInstantly)">
            <div
                v-if="activeImage"
                ref="dialog"
                role="dialog"
                aria-modal="true"
                tabindex="-1"
                :aria-label="label"
                class="fixed inset-0 z-50 flex items-center justify-center bg-ink/95 p-4 outline-none sm:p-10"
                @keydown="onKeydown"
                @click.self="close"
            >
                <button
                    ref="closeButton"
                    type="button"
                    class="absolute top-4 right-4 rounded-full p-2 text-white transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                    aria-label="Sluiten"
                    @click="close"
                >
                    <X class="size-7" aria-hidden="true" />
                </button>

                <button
                    v-if="hasMultiple"
                    type="button"
                    class="absolute left-2 rounded-full p-2 text-white transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none sm:left-4"
                    aria-label="Vorige foto"
                    @click="show(-1)"
                >
                    <ChevronLeft class="size-8" aria-hidden="true" />
                </button>

                <Transition v-bind="fadeScale" appear>
                    <figure class="flex max-h-full max-w-6xl flex-col items-center">
                        <!-- Both photos share one grid cell while they cross-fade; only the shown photo is loaded. -->
                        <div class="grid place-items-center">
                            <Transition v-bind="fade">
                                <ResponsiveImage
                                    :key="activeImage.id"
                                    :src="activeImage.url"
                                    :srcset="activeImage.srcset"
                                    sizes="(min-width: 72rem) 72rem, 100vw"
                                    :alt="activeImage.alt"
                                    eager
                                    class="col-start-1 row-start-1 max-h-[80vh] w-auto object-contain"
                                />
                            </Transition>
                        </div>
                        <figcaption class="mt-3 text-center text-sm text-white/80" aria-live="polite">
                            <span v-if="activeImage.alt">{{ activeImage.alt }} · </span>
                            {{ (activeIndex ?? 0) + 1 }} / {{ images.length }}
                        </figcaption>
                    </figure>
                </Transition>

                <button
                    v-if="hasMultiple"
                    type="button"
                    class="absolute right-2 rounded-full p-2 text-white transition hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none sm:right-4"
                    aria-label="Volgende foto"
                    @click="show(1)"
                >
                    <ChevronRight class="size-8" aria-hidden="true" />
                </button>
            </div>
        </Transition>
    </Teleport>
</template>
