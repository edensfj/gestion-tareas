<script setup lang="ts">
import { computed } from 'vue';
import IconCalendar from '~icons/material-symbols/calendar-today-rounded';
import IconOverdue from '~icons/material-symbols/event-busy-rounded';
import { daysUntil, formatShortDate } from '@/utils/dates';

const props = withDefaults(
    defineProps<{ date: string | null; completed?: boolean; chip?: boolean; labelOnly?: boolean }>(),
    { completed: false, chip: false, labelOnly: false },
);

const state = computed<'none' | 'done' | 'overdue' | 'today' | 'normal'>(() => {
    if (!props.date) {
        return 'none';
    }

    if (props.completed) {
        return 'done';
    }

    const days = daysUntil(props.date);

    return days < 0 ? 'overdue' : days === 0 ? 'today' : 'normal';
});

const tone = computed(() => {
    const map = {
        none: 'text-ink-mute',
        done: 'text-ink-mute line-through',
        overdue: props.chip ? 'bg-error text-white' : 'text-error',
        today: props.chip
            ? 'bg-warning/16 text-warning-dark dark:text-warning-light'
            : 'text-warning-dark dark:text-warning',
        normal: 'text-ink-soft',
    } as const;

    return map[state.value];
});

const badge = computed(() => ({ overdue: 'Vencida', today: 'Vence hoy' })[state.value as 'overdue' | 'today'] ?? null);
</script>

<template>
    <span
        v-if="labelOnly"
        v-show="badge"
        :class="[
            'inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-bold whitespace-nowrap',
            state === 'overdue' ? 'bg-error text-white' : 'bg-warning/16 text-warning-dark dark:text-warning-light',
        ]"
        role="status"
    >
        <component :is="state === 'overdue' ? IconOverdue : IconCalendar" class="size-3.5" aria-hidden="true" />
        {{ badge }}
    </span>
    <span
        v-else-if="date"
        :title="badge ?? undefined"
        :class="[
            'inline-flex items-center gap-1 text-xs font-semibold whitespace-nowrap',
            chip ? 'rounded-md px-1.5 py-0.5' : '',
            tone,
        ]"
    >
        <component :is="state === 'overdue' ? IconOverdue : IconCalendar" class="size-3.5" aria-hidden="true" />
        <span class="sr-only">{{ badge ?? 'Fecha límite' }}:</span>
        {{ state === 'today' ? 'Hoy' : formatShortDate(date) }}
    </span>
    <span v-else class="text-xs text-ink-mute">Sin fecha</span>
</template>
