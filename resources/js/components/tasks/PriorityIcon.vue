<script setup lang="ts">
import IconDown from '~icons/material-symbols/keyboard-arrow-down-rounded';
import IconUp from '~icons/material-symbols/keyboard-arrow-up-rounded';
import IconCritical from '~icons/material-symbols/keyboard-double-arrow-up-rounded';
import IconMedium from '~icons/material-symbols/drag-handle-rounded';
import type { TaskPriority } from '@/types';
import { priorityLabels } from '@/utils/labels';

withDefaults(defineProps<{ priority: TaskPriority; showLabel?: boolean }>(), { showLabel: false });

const icons = { baja: IconDown, media: IconMedium, alta: IconUp, critica: IconCritical } as const;
const colors = { baja: 'text-info', media: 'text-warning', alta: 'text-error', critica: 'text-error' } as const;
</script>

<template>
    <span class="inline-flex items-center gap-1.5" :title="`Prioridad ${priorityLabels[priority]}`">
        <component :is="icons[priority]" :class="['size-5 shrink-0', colors[priority]]" aria-hidden="true" />
        <span :class="showLabel ? 'text-sm' : 'sr-only'">
            {{ showLabel ? '' : 'Prioridad ' }}{{ priorityLabels[priority] }}
        </span>
    </span>
</template>
