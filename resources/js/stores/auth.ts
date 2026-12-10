import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { authApi } from '@/services/api';
import { disconnectRealtime } from '@/services/echo';
import { TOKEN_KEY } from '@/services/http';
import type { LoginPayload, User } from '@/types';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const token = ref<string | null>(localStorage.getItem(TOKEN_KEY));
    const initialized = ref(false);

    const isAuthenticated = computed(() => token.value !== null && user.value !== null);
    const isAdmin = computed(() => user.value?.role === 'admin');

    function setToken(value: string | null): void {
        token.value = value;

        if (value === null) {
            localStorage.removeItem(TOKEN_KEY);
        } else {
            localStorage.setItem(TOKEN_KEY, value);
        }
    }

    async function login(payload: LoginPayload): Promise<void> {
        const response = await authApi.login(payload);
        setToken(response.access_token);
        user.value = response.user;
        initialized.value = true;
    }

    async function restore(): Promise<void> {
        if (initialized.value) {
            return;
        }

        if (token.value !== null) {
            try {
                user.value = await authApi.me();
            } catch {
                clear();
            }
        }

        initialized.value = true;
    }

    function clear(): void {
        disconnectRealtime();
        setToken(null);
        user.value = null;
    }

    function setUser(value: User): void {
        user.value = value;
    }

    async function logout(): Promise<void> {
        try {
            await authApi.logout();
        } finally {
            clear();
        }
    }

    return { user, token, initialized, isAuthenticated, isAdmin, login, restore, logout, clear, setUser };
});
