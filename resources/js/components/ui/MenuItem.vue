<script setup lang="ts">
withDefaults(defineProps<{ active?: boolean; danger?: boolean; disabled?: boolean }>(), {
    active: false,
    danger: false,
    disabled: false,
});

const emit = defineEmits<{ select: [] }>();
</script>

<template>
    <button
        type="button"
        role="menuitem"
        :disabled="disabled"
        :class="[
            'flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50',
            danger ? 'text-error hover:bg-error/8' : 'hover:bg-hover',
            active ? 'bg-hover font-semibold' : '',
        ]"
        @click="emit('select')"
    >
        <slot />
    </button>
</template>
