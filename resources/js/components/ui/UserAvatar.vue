<script setup lang="ts">
import { computed } from 'vue';
import type { User } from '@/types';
import { initials } from '@/utils/dates';

const props = withDefaults(
    defineProps<{ user: Pick<User, 'id' | 'name' | 'avatar'> | null | undefined; size?: 'xs' | 'sm' | 'md' | 'lg' }>(),
    { size: 'sm' },
);

const palette = [
    'bg-primary/16 text-primary-dark dark:text-primary-light',
    'bg-info/16 text-info-dark dark:text-info-light',
    'bg-warning/16 text-warning-dark dark:text-warning-light',
    'bg-secondary/16 text-secondary-dark dark:text-secondary-light',
    'bg-error/16 text-error-dark dark:text-error-light',
    'bg-success/16 text-success-dark dark:text-success-light',
];

const sizes = {
    xs: 'size-6 text-[10px]',
    sm: 'size-8 text-xs',
    md: 'size-10 text-sm',
    lg: 'size-12 text-base',
} as const;
const color = computed(() => palette[(props.user?.id ?? 0) % palette.length]);
</script>

<template>
    <img
        v-if="user?.avatar"
        :src="user.avatar"
        :alt="user.name"
        :class="['shrink-0 rounded-full object-cover', sizes[size]]"
    />
    <span
        v-else-if="user"
        :title="user.name"
        :class="['inline-flex shrink-0 items-center justify-center rounded-full font-bold', color, sizes[size]]"
    >
        <span aria-hidden="true">{{ initials(user.name) }}</span>
        <span class="sr-only">{{ user.name }}</span>
    </span>
    <span
        v-else
        title="Sin asignar"
        :class="[
            'inline-flex shrink-0 items-center justify-center rounded-full border border-dashed border-line-strong text-ink-mute',
            sizes[size],
        ]"
    >
        <span aria-hidden="true">?</span>
        <span class="sr-only">Sin asignar</span>
    </span>
</template>
