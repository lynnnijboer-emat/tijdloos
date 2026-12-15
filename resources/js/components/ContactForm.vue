<script setup lang="ts">
import { Form, usePage } from '@inertiajs/vue3';
import { Loader2Icon } from 'lucide-vue-next';
import { computed, useId } from 'vue';
import { store } from '@/routes/contact';

const props = withDefaults(
    defineProps<{
        /** `light` for a light background, `dark` for the brand-coloured blocks. */
        tone?: 'light' | 'dark';
    }>(),
    { tone: 'light' },
);

const page = usePage();

const successMessage = computed<string | null>(() => {
    const message = page.flash.contactSuccess;

    return typeof message === 'string' ? message : null;
});

const id = useId();

const fields = [
    { name: 'first_name', label: 'Voornaam', type: 'text', autocomplete: 'given-name', half: true },
    { name: 'last_name', label: 'Achternaam', type: 'text', autocomplete: 'family-name', half: true },
    { name: 'email', label: 'E-mail', type: 'email', autocomplete: 'email', half: false },
] as const;

const isDark = computed(() => props.tone === 'dark');

const labelClass = computed(() => (isDark.value ? 'text-white' : 'text-ink'));
const errorClass = computed(() => (isDark.value ? 'text-white' : 'text-red-700'));
const inputClass = computed(() => ['mt-2 block w-full rounded-none border bg-white px-4 py-3 text-ink placeholder:text-ink-soft/60 focus:outline-2 focus:outline-offset-2', isDark.value ? 'border-white/40 focus:outline-white' : 'border-stone focus:outline-brand']);
const buttonClass = computed(() => ['inline-flex items-center rounded-full px-8 py-3 text-sm font-semibold tracking-wide transition disabled:cursor-not-allowed disabled:opacity-60', isDark.value ? 'bg-white text-brand hover:bg-sand' : 'bg-brand text-white hover:bg-brand-dark']);
</script>

<template>
    <Form :action="store()" :options="{ preserveScroll: true }" reset-on-success class="grid gap-6 sm:grid-cols-2" novalidate v-slot="{ errors, processing }">
        <!-- The live region stays mounted (hidden while empty) so screen readers announce the message reliably. -->
        <div role="status" class="empty:hidden sm:col-span-2">
            <Transition enter-active-class="transition-opacity duration-500 ease-soft motion-reduce:transition-none" enter-from-class="opacity-0">
                <div v-if="successMessage" class="border-l-4 bg-white px-4 py-3 text-ink" :class="isDark ? 'border-sand' : 'border-brand'">
                    {{ successMessage }}
                </div>
            </Transition>
        </div>

        <p v-if="errors.form" role="alert" class="sm:col-span-2" :class="errorClass">
            {{ errors.form }}
        </p>

        <div v-for="field in fields" :key="field.name" :class="field.half ? '' : 'sm:col-span-2'">
            <label :for="`${id}-${field.name}`" class="block text-sm font-semibold" :class="labelClass">{{ field.label }}</label>
            <input :id="`${id}-${field.name}`" :name="field.name" :type="field.type" :autocomplete="field.autocomplete" required :aria-invalid="errors[field.name] ? 'true' : undefined" :aria-describedby="errors[field.name] ? `${id}-${field.name}-error` : undefined" :class="inputClass" />
            <p v-if="errors[field.name]" :id="`${id}-${field.name}-error`" class="mt-2 text-sm" :class="errorClass">
                {{ errors[field.name] }}
            </p>
        </div>

        <div class="sm:col-span-2">
            <label :for="`${id}-message`" class="block text-sm font-semibold" :class="labelClass">Bericht</label>
            <textarea :id="`${id}-message`" name="message" rows="5" required :aria-invalid="errors.message ? 'true' : undefined" :aria-describedby="errors.message ? `${id}-message-error` : undefined" :class="inputClass" />
            <p v-if="errors.message" :id="`${id}-message-error`" class="mt-2 text-sm" :class="errorClass">
                {{ errors.message }}
            </p>
        </div>

        <!-- Honeypot: hidden from visitors and assistive technology, only bots fill it in. -->
        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
            <label :for="`${id}-website`">Website</label>
            <input :id="`${id}-website`" type="text" name="website" tabindex="-1" autocomplete="off" />
        </div>

        <div class="sm:col-span-2">
            <button type="submit" :disabled="processing" :aria-busy="processing" :class="buttonClass">
                <Loader2Icon v-if="processing" class="mr-2 size-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                {{ processing ? 'Versturen…' : 'Verstuur bericht' }}
            </button>
        </div>
    </Form>
</template>
