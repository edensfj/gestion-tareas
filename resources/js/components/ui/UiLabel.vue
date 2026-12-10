<script setup lang="ts">
import type { Tone } from '@/types';
import { filledTone, softTone } from '@/utils/labels';

withDefaults(defineProps<{ tone?: Tone; variant?: 'soft' | 'filled'; size?: 'sm' | 'md' }>(), {
    tone: 'default',
    variant: 'soft',
    size: 'md',
});
</script>

<template>
    <span
        :class="[
            'inline-flex shrink-0 items-center justify-center gap-1 rounded-md font-bold whitespace-nowrap',
            size === 'sm' ? 'h-5 min-w-5 px-1.5 text-[11px]' : 'h-6 min-w-6 px-1.5 text-xs',
            variant === 'soft' ? softTone[tone] : filledTone[tone],
        ]"
    >
        <slot />
    </span>
</template>
