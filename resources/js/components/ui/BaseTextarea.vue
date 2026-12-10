<script setup lang="ts">
import { useId } from 'vue';
import FieldShell from '@/components/ui/FieldShell.vue';

withDefaults(
    defineProps<{
        label?: string;
        placeholder?: string;
        error?: string | undefined;
        rows?: number;
        required?: boolean;
        disabled?: boolean;
    }>(),
    { rows: 4, required: false, disabled: false },
);

const emit = defineEmits<{ blur: [] }>();

const model = defineModel<string | null>({ default: '' });
const id = useId();
</script>

<template>
    <FieldShell :id="id" :label="label" :error="error" :required="required">
        <textarea
            :id="id"
            v-model="model"
            :rows="rows"
            :placeholder="placeholder"
            :disabled="disabled"
            :aria-invalid="!!error"
            :aria-describedby="error ? `${id}-error` : undefined"
            class="block w-full resize-y rounded-lg border-0 bg-transparent px-3.5 py-4 text-[15px] text-ink outline-none placeholder:text-ink-mute focus:outline-none focus-visible:outline-none"
            @blur="emit('blur')"
        />
    </FieldShell>
</template>
