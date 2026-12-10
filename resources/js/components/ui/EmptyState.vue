<script setup lang="ts">
import IconEmpty from '~icons/material-symbols/assignment-outline-rounded';

defineProps<{ title: string; description?: string }>();
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-1 px-6 py-10 text-center">
        <span class="mb-3 flex size-20 items-center justify-center rounded-full bg-grey-500/8">
            <IconEmpty class="size-10 text-grey-500/60" />
        </span>
        <p class="font-heading text-base font-bold text-ink-soft">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-sm text-ink-mute">{{ description }}</p>
        <div v-if="$slots.default" class="mt-3"><slot /></div>
    </div>
</template>
