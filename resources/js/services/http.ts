import type { AxiosError } from 'axios';
import axios, { type AxiosInstance } from 'axios';
import type { ValidationErrors } from '@/types';

export const TOKEN_KEY = 'gt_token';

export class ApiError extends Error {
    constructor(
        message: string,
        public readonly status: number,
        public readonly errors: ValidationErrors = {},
        public readonly code: string | null = null,
    ) {
        super(message);
        this.name = 'ApiError';
    }

    get isValidation(): boolean {
        return this.status === 422;
    }
}

type UnauthorizedHandler = () => void;

let unauthorizedHandler: UnauthorizedHandler | null = null;
let disabledHandler: UnauthorizedHandler | null = null;

export function onUnauthorized(handler: UnauthorizedHandler): void {
    unauthorizedHandler = handler;
}

export function onAccountDisabled(handler: UnauthorizedHandler): void {
    disabledHandler = handler;
}

export const http: AxiosInstance = axios.create({
    baseURL: '/api/v1',
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

http.interceptors.request.use((config) => {
    const token = localStorage.getItem(TOKEN_KEY);

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    return config;
});

http.interceptors.response.use(
    (response) => response,
    (error: AxiosError<{ message?: string; errors?: ValidationErrors; code?: string }>) => {
        const status = error.response?.status ?? 0;
        const payload = error.response?.data;

        if (status === 401 && !error.config?.url?.includes('auth/login')) {
            unauthorizedHandler?.();
        }

        if (status === 403 && payload?.code === 'account_disabled') {
            disabledHandler?.();
        }

        const fallback =
            status === 0
                ? 'No fue posible conectar con el servidor. Verifica tu conexión.'
                : status >= 500
                  ? 'Ocurrió un error inesperado en el servidor.'
                  : 'No se pudo completar la solicitud.';

        return Promise.reject(
            new ApiError(payload?.message ?? fallback, status, payload?.errors ?? {}, payload?.code ?? null),
        );
    },
);

export function errorMessage(error: unknown): string {
    if (error instanceof ApiError) {
        return error.message;
    }

    return error instanceof Error ? error.message : 'Ocurrió un error inesperado.';
}
