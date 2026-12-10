<script setup lang="ts">
import { computed, useAttrs, useId, useSlots } from 'vue';
import FieldShell from '@/components/ui/FieldShell.vue';

const props = withDefaults(
    defineProps<{
        label?: string;
        type?: string;
        placeholder?: string;
        error?: string | undefined;
        hint?: string;
        required?: boolean;
        disabled?: boolean;
        autocomplete?: string;
        size?: 'sm' | 'md';
    }>(),
    { type: 'text', required: false, disabled: false, size: 'md' },
);

const emit = defineEmits<{ blur: [] }>();

defineOptions({ inheritAttrs: false });

const model = defineModel<string | number | null>({ default: '' });
const id = useId();
const attrs = useAttrs();
const slots = useSlots();

const rootClass = computed(() => attrs.class);
const inputAttrs = computed(() => {
    const { class: _omit, ...rest } = attrs;
    void _omit;
    return rest;
});
const describedBy = computed(() => (props.error ? `${id}-error` : props.hint ? `${id}-hint` : undefined));
</script>

<template>
    <div :class="rootClass">
        <FieldShell :id="id" :label="label" :error="error" :hint="hint" :required="required">
            <span
                v-if="slots.start"
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-mute"
            >
                <slot name="start" />
            </span>
            <input
                :id="id"
                v-model="model"
                v-bind="inputAttrs"
                :type="type"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :autocomplete="autocomplete"
                :aria-invalid="!!error"
                :aria-describedby="describedBy"
                :class="[
                    'block w-full rounded-lg border-0 bg-transparent text-ink outline-none placeholder:text-ink-mute focus:outline-none focus-visible:outline-none disabled:text-ink-mute',
                    size === 'sm' ? 'h-10 text-sm' : 'h-[54px] text-[15px]',
                    slots.start ? 'pl-10' : 'pl-3.5',
                    slots.end ? 'pr-11' : 'pr-3.5',
                ]"
                @blur="emit('blur')"
            />
            <span v-if="slots.end" class="absolute inset-y-0 right-0 flex items-center pr-2">
                <slot name="end" />
            </span>
        </FieldShell>
    </div>
</template>
