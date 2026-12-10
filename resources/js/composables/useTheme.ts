import { useDark, useToggle } from '@vueuse/core';

const isDark = useDark({ storageKey: 'theme', valueDark: 'dark', valueLight: 'light' });
const toggle = useToggle(isDark);

export function useTheme() {
    return { isDark, toggle };
}
