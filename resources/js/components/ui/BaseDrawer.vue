<script setup lang="ts">
import { useTemplateRef } from 'vue';
import { useOverlay } from '@/composables/useOverlay';

const props = withDefaults(defineProps<{ open: boolean; label: string; width?: 'md' | 'lg' }>(), { width: 'lg' });

const emit = defineEmits<{ close: [] }>();

const panel = useTemplateRef<HTMLElement>('panel');

useOverlay(
    () => props.open,
    panel,
    () => emit('close'),
);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-50 bg-grey-800/32 dark:bg-grey-900/64"
                aria-hidden="true"
                @click="emit('close')"
            />
        </Transition>
        <Transition
            enter-active-class="transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
            enter-from-class="translate-x-full"
            leave-active-class="transition-transform duration-200 ease-in"
            leave-to-class="translate-x-full"
        >
            <aside
                v-if="open"
                ref="panel"
                role="dialog"
                aria-modal="true"
                :aria-label="label"
                tabindex="-1"
                :class="[
                    'fixed inset-y-0 right-0 z-50 flex w-full flex-col bg-paper shadow-dropdown outline-none',
                    width === 'lg' ? 'sm:w-[560px] xl:w-[640px]' : 'sm:w-[420px]',
                ]"
            >
                <slot />
            </aside>
        </Transition>
    </Teleport>
</template>
