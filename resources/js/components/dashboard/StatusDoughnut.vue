<script setup lang="ts">
import { ArcElement, Chart as ChartJS, Tooltip, type ChartData, type ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { useTheme } from '@/composables/useTheme';
import type { TaskStatus } from '@/types';
import { statusLabels, statusTone, TASK_STATUSES, toneHex } from '@/utils/labels';

const props = defineProps<{ data: Record<TaskStatus, number> }>();

ChartJS.register(ArcElement, Tooltip);

const { isDark } = useTheme();

const total = computed(() => TASK_STATUSES.reduce((sum, status) => sum + props.data[status], 0));

const chartData = computed<ChartData<'doughnut'>>(() => ({
    labels: TASK_STATUSES.map((status) => statusLabels[status]),
    datasets: [
        {
            data: TASK_STATUSES.map((status) => props.data[status]),
            backgroundColor: TASK_STATUSES.map((status) => toneHex[statusTone[status]]),
            borderColor: isDark.value ? '#1C252E' : '#FFFFFF',
            borderWidth: 3,
            hoverOffset: 4,
        },
    ],
}));

const options = computed<ChartOptions<'doughnut'>>(() => ({
    responsive: true,
    maintainAspectRatio: false,
    cutout: '78%',
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: isDark.value ? '#28323D' : '#1C252E',
            padding: 10,
            cornerRadius: 8,
        },
    },
}));
</script>

<template>
    <div>
        <div
            class="relative mx-auto h-56 max-w-56"
            role="img"
            :aria-label="`Distribución de ${total} tareas por estado`"
        >
            <Doughnut :data="chartData" :options="options" />
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-sm text-ink-soft">Total</span>
                <span class="font-heading text-3xl font-bold tabular-nums">{{ total }}</span>
            </div>
        </div>
        <ul class="mt-6 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-dashed border-line pt-5">
            <li v-for="status in TASK_STATUSES" :key="status" class="flex items-center gap-2 text-sm">
                <span
                    class="size-3 rounded"
                    :style="{ backgroundColor: toneHex[statusTone[status]] }"
                    aria-hidden="true"
                />
                <span class="flex-1 text-ink-soft">{{ statusLabels[status] }}</span>
                <span class="font-bold tabular-nums">{{ data[status] }}</span>
            </li>
        </ul>
    </div>
</template>
