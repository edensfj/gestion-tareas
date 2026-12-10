<script setup lang="ts">
import { computed } from 'vue';
import BaseSpinner from '@/components/ui/BaseSpinner.vue';

type Variant = 'contained' | 'primary' | 'soft' | 'outlined' | 'text' | 'danger';
type Size = 'sm' | 'md' | 'lg';

const props = withDefaults(
    defineProps<{
        variant?: Variant;
        size?: Size;
        type?: 'button' | 'submit' | 'reset';
        loading?: boolean;
        disabled?: boolean;
        block?: boolean;
        icon?: boolean;
    }>(),
    { variant: 'contained', size: 'md', type: 'button', loading: false, disabled: false, block: false, icon: false },
);

const variants: Record<Variant, string> = {
    contained:
        'bg-grey-800 text-white hover:bg-grey-700 dark:bg-white dark:text-grey-800 dark:hover:bg-grey-400 disabled:bg-grey-500/24 disabled:text-grey-500',
    primary:
        'bg-primary text-white hover:bg-primary-dark hover:shadow-[0_8px_16px_0_rgb(0_167_111/0.24)] disabled:opacity-50',
    soft: 'bg-grey-500/8 text-ink hover:bg-grey-500/24 disabled:text-ink-mute',
    outlined: 'border border-line-strong text-ink hover:bg-hover hover:border-ink disabled:text-ink-mute',
    text: 'text-ink hover:bg-hover disabled:text-ink-mute',
    danger: 'bg-error/16 text-error-dark hover:bg-error/32 dark:text-error-light disabled:opacity-50',
};

const sizes = computed(() => {
    if (props.icon) {
        return { sm: 'size-8 rounded-full', md: 'size-9 rounded-full', lg: 'size-11 rounded-full' }[props.size];
    }

    return {
        sm: 'h-8 px-2.5 text-[13px] rounded-lg',
        md: 'h-9 px-3 text-sm rounded-lg',
        lg: 'h-12 px-5 text-[15px] rounded-lg',
    }[props.size];
});
</script>

<template>
    <button
        :type="type"
        :class="[
            'inline-flex shrink-0 items-center justify-center gap-2 font-bold transition-all duration-150 disabled:cursor-not-allowed',
            variants[variant],
            sizes,
            block ? 'w-full' : '',
        ]"
        :disabled="disabled || loading"
        :aria-busy="loading"
    >
        <BaseSpinner v-if="loading" class="size-4" />
        <slot />
    </button>
</template>
