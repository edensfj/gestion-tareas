import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { Toast, ToastType } from '@/types';

export const useNotificationStore = defineStore('notifications', () => {
    const toasts = ref<Toast[]>([]);
    let sequence = 0;

    function push(type: ToastType, message: string, timeout = 4000): void {
        const id = ++sequence;
        toasts.value.push({ id, type, message });
        window.setTimeout(() => dismiss(id), timeout);
    }

    function dismiss(id: number): void {
        toasts.value = toasts.value.filter((toast) => toast.id !== id);
    }

    return {
        toasts,
        dismiss,
        success: (message: string) => push('success', message),
        error: (message: string) => push('error', message, 6000),
        info: (message: string) => push('info', message),
    };
});
