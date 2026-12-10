<script setup lang="ts">
withDefaults(
    defineProps<{
        id: string;
        label?: string;
        error?: string | undefined;
        hint?: string;
        required?: boolean;
        focused?: boolean;
    }>(),
    { required: false, focused: false },
);
</script>

<template>
    <div class="min-w-0">
        <div class="group relative">
            <slot />
            <fieldset
                aria-hidden="true"
                :class="[
                    'pointer-events-none absolute inset-0 -top-[5px] m-0 rounded-lg border px-2 transition-colors',
                    error
                        ? 'border-error'
                        : 'border-line-strong group-focus-within:border-2 group-focus-within:border-ink group-hover:border-ink',
                ]"
            >
                <legend
                    :class="[
                        'invisible h-[11px] max-w-full text-xs font-semibold whitespace-nowrap',
                        label ? 'px-1' : 'w-0 p-0',
                    ]"
                >
                    <span v-if="label">{{ label }}{{ required ? ' *' : '' }}</span>
                </legend>
            </fieldset>
            <label
                v-if="label"
                :for="id"
                :class="[
                    'pointer-events-none absolute -top-2 left-3 px-0.5 text-xs leading-4 font-semibold transition-colors',
                    error ? 'text-error' : 'text-ink-soft group-focus-within:text-ink',
                ]"
            >
                {{ label }}
                <span v-if="required" aria-hidden="true">*</span>
            </label>
        </div>
        <p v-if="error" :id="`${id}-error`" class="mt-1.5 px-3.5 text-xs text-error" role="alert">{{ error }}</p>
        <p v-else-if="hint" :id="`${id}-hint`" class="mt-1.5 px-3.5 text-xs text-ink-mute">{{ hint }}</p>
    </div>
</template>
