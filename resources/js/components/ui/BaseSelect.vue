<script setup lang="ts" generic="T extends string | number">
import { useId } from 'vue';
import IconChevron from '~icons/material-symbols/keyboard-arrow-down-rounded';
import FieldShell from '@/components/ui/FieldShell.vue';
import type { SelectOption } from '@/types';

withDefaults(
    defineProps<{
        options: SelectOption<T>[];
        label?: string;
        placeholder?: string;
        error?: string | undefined;
        required?: boolean;
        disabled?: boolean;
        size?: 'sm' | 'md';
    }>(),
    { required: false, disabled: false, size: 'md' },
);

const emit = defineEmits<{ blur: [] }>();

const model = defineModel<T | '' | null>({ default: '' });
const id = useId();
</script>

<template>
    <FieldShell :id="id" :label="label" :error="error" :required="required">
        <select
            :id="id"
            v-model="model"
            :disabled="disabled"
            :aria-invalid="!!error"
            :aria-describedby="error ? `${id}-error` : undefined"
            :class="[
                'block w-full cursor-pointer appearance-none rounded-lg border-0 bg-transparent pr-9 pl-3.5 text-ink outline-none focus:outline-none focus-visible:outline-none disabled:text-ink-mute',
                size === 'sm' ? 'h-10 text-sm' : 'h-[54px] text-[15px]',
            ]"
            @blur="emit('blur')"
        >
            <option v-if="placeholder !== undefined" value="" class="bg-paper">{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value" class="bg-paper">
                {{ option.label }}
            </option>
        </select>
        <IconChevron class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-soft" />
    </FieldShell>
</template>
