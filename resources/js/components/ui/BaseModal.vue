<script setup lang="ts">
import { useId, useTemplateRef } from 'vue';
import IconClose from '~icons/material-symbols/close-rounded';
import { useOverlay } from '@/composables/useOverlay';

const props = withDefaults(defineProps<{ open: boolean; title: string; size?: 'sm' | 'md' | 'lg' }>(), {
    size: 'md',
});

const emit = defineEmits<{ close: [] }>();

const panel = useTemplateRef<HTMLElement>('panel');
const titleId = useId();
const widths = { sm: 'sm:max-w-sm', md: 'sm:max-w-lg', lg: 'sm:max-w-3xl' } as const;

useOverlay(
    () => props.open,
    panel,
    () => emit('close'),
);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6">
                <div
                    class="absolute inset-0 bg-grey-800/48 dark:bg-grey-900/72"
                    aria-hidden="true"
                    @click="emit('close')"
                />
                <div
                    ref="panel"
                    role="dialog"
                    aria-modal="true"
                    :aria-labelledby="titleId"
                    tabindex="-1"
                    :class="[
                        'relative flex max-h-[92dvh] w-full flex-col rounded-t-2xl bg-paper shadow-dropdown outline-none sm:rounded-2xl',
                        widths[size],
                    ]"
                >
                    <header class="flex items-center justify-between gap-4 px-6 pt-6 pb-4">
                        <h2 :id="titleId" class="font-heading text-lg font-bold">{{ title }}</h2>
                        <button
                            type="button"
                            class="-mr-2 rounded-full p-1.5 text-ink-mute hover:bg-hover hover:text-ink"
                            aria-label="Cerrar"
                            @click="emit('close')"
                        >
                            <IconClose class="size-5" />
                        </button>
                    </header>
                    <div class="overflow-y-auto px-6 pt-2 pb-6">
                        <slot />
                    </div>
                    <footer v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 px-6 pb-6">
                        <slot name="footer" />
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
