<script setup lang="ts">
defineProps<{ title: string; subheader?: string; titleId?: string }>();
</script>

<template>
    <div class="flex items-start gap-3 px-6 pt-6">
        <div class="min-w-0 flex-1">
            <h2 :id="titleId" class="text-lg font-bold">{{ title }}</h2>
            <p v-if="subheader" class="mt-1 text-sm text-ink-soft">{{ subheader }}</p>
        </div>
        <slot name="action" />
    </div>
</template>
