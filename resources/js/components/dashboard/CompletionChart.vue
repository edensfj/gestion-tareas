<script setup lang="ts">
import {
    CategoryScale,
    Chart as ChartJS,
    Filler,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
    type ChartData,
    type ChartOptions,
    type ScriptableContext,
} from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';
import { useTheme } from '@/composables/useTheme';
import { toneHex } from '@/utils/labels';

const props = defineProps<{ data: { date: string; total: number }[] }>();

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Filler, Tooltip);

const { isDark } = useTheme();
const accent = toneHex.primary;
const channels = [1, 3, 5].map((start) => parseInt(accent.slice(start, start + 2), 16)).join(',');
const formatter = new Intl.DateTimeFormat('es-CO', { day: 'numeric', month: 'short' });

function gradient(context: ScriptableContext<'line'>): CanvasGradient | string {
    const { ctx, chartArea } = context.chart;

    if (!chartArea) {
        return `rgba(${channels},0.2)`;
    }

    const fill = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
    fill.addColorStop(0, `rgba(${channels},0.32)`);
    fill.addColorStop(1, `rgba(${channels},0)`);

    return fill;
}

const chartData = computed<ChartData<'line'>>(() => ({
    labels: props.data.map((point) => formatter.format(new Date(`${point.date}T00:00:00`)).replace('.', '')),
    datasets: [
        {
            label: 'Completadas',
            data: props.data.map((point) => point.total),
            borderColor: accent,
            borderWidth: 3,
            backgroundColor: gradient,
            fill: true,
            tension: 0.4,
            cubicInterpolationMode: 'monotone',
            pointRadius: 0,
            pointHoverRadius: 6,
            pointHoverBackgroundColor: accent,
            pointHoverBorderColor: isDark.value ? '#1C252E' : '#FFFFFF',
            pointHoverBorderWidth: 3,
        },
    ],
}));

const options = computed<ChartOptions<'line'>>(() => {
    const tick = '#919EAB';
    const grid = 'rgba(145,158,171,0.2)';

    return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: isDark.value ? '#28323D' : '#1C252E',
                padding: 10,
                cornerRadius: 8,
                displayColors: false,
            },
        },
        scales: {
            x: {
                ticks: { color: tick, maxRotation: 0, autoSkipPadding: 16 },
                grid: { display: false },
                border: { display: false },
            },
            y: {
                beginAtZero: true,
                ticks: { color: tick, precision: 0 },
                grid: { color: grid },
                border: { display: false, dash: [3, 3] },
            },
        },
    };
});
</script>

<template>
    <div class="h-72" role="img" aria-label="Tareas completadas por día en las últimas dos semanas">
        <Line :data="chartData" :options="options" />
    </div>
</template>
