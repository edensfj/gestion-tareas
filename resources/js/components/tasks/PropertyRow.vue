<script setup lang="ts">
defineProps<{ label: string; forId?: string }>();
</script>

<template>
    <div class="flex min-h-10 items-center gap-3">
        <component :is="forId ? 'label' : 'span'" :for="forId" class="w-28 shrink-0 text-sm text-ink-soft sm:w-32">
            {{ label }}
        </component>
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <slot />
        </div>
    </div>
</template>
