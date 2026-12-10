<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{ id: number; name: string; size?: 'xs' | 'sm' | 'md' }>(), { size: 'md' });

const palette = [
    'bg-primary/16 text-primary-dark dark:text-primary-light',
    'bg-secondary/16 text-secondary-dark dark:text-secondary-light',
    'bg-info/16 text-info-dark dark:text-info-light',
    'bg-warning/16 text-warning-dark dark:text-warning-light',
    'bg-error/16 text-error-dark dark:text-error-light',
];

const sizes = {
    xs: 'size-5 rounded text-[10px]',
    sm: 'size-7 rounded-md text-xs',
    md: 'size-10 rounded-lg text-sm',
} as const;

const letters = computed(
    () =>
        props.name
            .split(/\s+/)
            .filter((word) => word.length > 2)
            .slice(0, 2)
            .map((word) => word.charAt(0).toUpperCase())
            .join('') || props.name.charAt(0).toUpperCase(),
);
</script>

<template>
    <span
        :class="[
            'inline-flex shrink-0 items-center justify-center font-bold',
            palette[id % palette.length],
            sizes[size],
        ]"
        aria-hidden="true"
    >
        {{ letters }}
    </span>
</template>
