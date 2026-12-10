<script setup lang="ts">
import IconError from '~icons/material-symbols/warning-rounded';
import IconInfo from '~icons/material-symbols/info-rounded';

withDefaults(defineProps<{ tone?: 'error' | 'info'; retry?: boolean }>(), { tone: 'error', retry: false });

const emit = defineEmits<{ retry: [] }>();
</script>

<template>
    <div
        role="alert"
        :class="[
            'flex items-start gap-3 rounded-lg px-4 py-3 text-sm',
            tone === 'error'
                ? 'bg-error-lighter text-error-dark dark:bg-error/16 dark:text-error-light'
                : 'bg-info-lighter text-info-dark dark:bg-info/16 dark:text-info-light',
        ]"
    >
        <component :is="tone === 'error' ? IconError : IconInfo" class="mt-px size-5 shrink-0" />
        <div class="flex-1"><slot /></div>
        <button
            v-if="retry"
            type="button"
            class="shrink-0 font-bold underline-offset-2 hover:underline"
            @click="emit('retry')"
        >
            Reintentar
        </button>
    </div>
</template>
