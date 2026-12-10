<script setup lang="ts">
import { storeToRefs } from 'pinia';
import IconSuccess from '~icons/material-symbols/check-circle-rounded';
import IconClose from '~icons/material-symbols/close-rounded';
import IconError from '~icons/material-symbols/warning-rounded';
import IconInfo from '~icons/material-symbols/info-rounded';
import { useNotificationStore } from '@/stores/notifications';

const store = useNotificationStore();
const { toasts } = storeToRefs(store);

const styles = {
    success: { icon: IconSuccess, tone: 'bg-success/16 text-success' },
    error: { icon: IconError, tone: 'bg-error/16 text-error' },
    info: { icon: IconInfo, tone: 'bg-info/16 text-info' },
} as const;
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 bottom-0 z-[60] flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6"
        aria-live="polite"
    >
        <TransitionGroup
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-3 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :role="toast.type === 'error' ? 'alert' : 'status'"
                class="pointer-events-auto flex w-full max-w-[360px] items-center gap-3 rounded-xl bg-paper p-2 pr-3 text-sm shadow-dropdown ring-1 ring-line"
            >
                <span
                    :class="['flex size-10 shrink-0 items-center justify-center rounded-lg', styles[toast.type].tone]"
                >
                    <component :is="styles[toast.type].icon" class="size-6" />
                </span>
                <p class="flex-1 font-semibold">{{ toast.message }}</p>
                <button
                    type="button"
                    class="rounded-full p-1 text-ink-mute hover:bg-hover hover:text-ink"
                    aria-label="Cerrar notificación"
                    @click="store.dismiss(toast.id)"
                >
                    <IconClose class="size-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
