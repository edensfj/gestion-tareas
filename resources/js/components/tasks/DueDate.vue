<script setup lang="ts">
import { computed } from 'vue';
import IconCalendar from '~icons/material-symbols/calendar-today-rounded';
import { daysUntil, formatShortDate } from '@/utils/dates';

const props = withDefaults(defineProps<{ date: string | null; completed?: boolean; chip?: boolean }>(), {
    completed: false,
    chip: false,
});

const state = computed<'none' | 'done' | 'overdue' | 'soon' | 'normal'>(() => {
    if (!props.date) {
        return 'none';
    }

    if (props.completed) {
        return 'done';
    }

    const days = daysUntil(props.date);

    return days < 0 ? 'overdue' : days <= 2 ? 'soon' : 'normal';
});

const tone = computed(() => {
    const map = {
        none: 'text-ink-mute',
        done: 'text-ink-mute line-through',
        overdue: props.chip ? 'bg-error/16 text-error-dark dark:text-error-light' : 'text-error',
        soon: props.chip
            ? 'bg-warning/16 text-warning-dark dark:text-warning-light'
            : 'text-warning-dark dark:text-warning',
        normal: 'text-ink-soft',
    } as const;

    return map[state.value];
});
</script>

<template>
    <span
        v-if="date"
        :class="[
            'inline-flex items-center gap-1 text-xs font-semibold whitespace-nowrap',
            chip ? 'rounded-md px-1.5 py-0.5' : '',
            tone,
        ]"
    >
        <IconCalendar class="size-3.5" aria-hidden="true" />
        <span class="sr-only">{{ state === 'overdue' ? 'Vencida:' : 'Fecha límite:' }}</span>
        {{ formatShortDate(date) }}
    </span>
    <span v-else class="text-xs text-ink-mute">Sin fecha</span>
</template>
