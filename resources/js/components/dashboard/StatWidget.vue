<script setup lang="ts">
import { computed } from 'vue';
import type { Tone } from '@/types';
import { toneHex } from '@/utils/labels';

const props = withDefaults(
    defineProps<{ title: string; value: number; total: number; tone: Tone; caption?: string; loading?: boolean }>(),
    { loading: false },
);

const radius = 26;
const circumference = 2 * Math.PI * radius;
const percent = computed(() => (props.total > 0 ? Math.round((props.value / props.total) * 100) : 0));
const offset = computed(() => circumference - (percent.value / 100) * circumference);
</script>

<template>
    <div class="flex items-center gap-4 card p-6">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-ink">{{ title }}</p>
            <p v-if="loading" class="mt-3 h-9 w-16 animate-pulse rounded-lg bg-grey-500/16" />
            <p v-else class="mt-2 font-heading text-[32px] leading-tight font-bold tabular-nums">{{ value }}</p>
            <p class="mt-1 text-xs text-ink-soft">
                <span class="font-semibold text-ink">{{ percent }}%</span>
                {{ caption ?? 'del total' }}
            </p>
        </div>
        <svg
            class="size-[72px] shrink-0 -rotate-90"
            viewBox="0 0 64 64"
            role="img"
            :aria-label="`${percent}% del total`"
        >
            <circle
                cx="32"
                cy="32"
                :r="radius"
                fill="none"
                stroke="currentColor"
                stroke-width="6"
                class="text-grey-500/16"
            />
            <circle
                cx="32"
                cy="32"
                :r="radius"
                fill="none"
                :stroke="toneHex[tone]"
                stroke-width="6"
                stroke-linecap="round"
                :stroke-dasharray="circumference"
                :stroke-dashoffset="loading ? circumference : offset"
                class="transition-[stroke-dashoffset] duration-700 ease-out"
            />
        </svg>
    </div>
</template>
