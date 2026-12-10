<script setup lang="ts">
import UiLabel from '@/components/ui/UiLabel.vue';
import type { TaskStatus } from '@/types';
import { statusLabels, statusTone } from '@/utils/labels';

defineProps<{ status: TaskStatus; size?: 'sm' | 'md' }>();
</script>

<template>
    <UiLabel :tone="statusTone[status]" :size="size">{{ statusLabels[status] }}</UiLabel>
</template>
