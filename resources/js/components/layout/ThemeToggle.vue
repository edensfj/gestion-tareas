<script setup lang="ts">
import IconMoon from '~icons/material-symbols/dark-mode-outline-rounded';
import IconSun from '~icons/material-symbols/light-mode-outline-rounded';
import { useTheme } from '@/composables/useTheme';

const { isDark, toggle } = useTheme();
</script>

<template>
    <button
        type="button"
        class="flex size-10 items-center justify-center rounded-full text-ink-soft transition hover:scale-105 hover:bg-hover hover:text-ink"
        :aria-label="isDark ? 'Activar modo claro' : 'Activar modo oscuro'"
        :aria-pressed="isDark"
        @click="toggle()"
    >
        <component :is="isDark ? IconSun : IconMoon" class="size-6" />
    </button>
</template>
