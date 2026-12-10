import { computed, reactive, type ComputedRef } from 'vue';
import { ApiError } from '@/services/http';
import type { ValidationErrors } from '@/types';

export type Rule<T> = (value: T) => string | true;

function asText(value: unknown): string {
    return typeof value === 'string' || typeof value === 'number' ? String(value) : '';
}

export const rules = {
    required:
        (message = 'Este campo es obligatorio.'): Rule<unknown> =>
        (value) =>
            (value !== null && value !== undefined && asText(value).trim() !== '') || message,
    email:
        (message = 'Ingresa un correo electrónico válido.'): Rule<unknown> =>
        (value) =>
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(asText(value)) || message,
    minLength:
        (min: number, message?: string): Rule<unknown> =>
        (value) =>
            asText(value).trim().length >= min || (message ?? `Debe tener al menos ${min} caracteres.`),
    maxLength:
        (max: number, message?: string): Rule<unknown> =>
        (value) =>
            asText(value).length <= max || (message ?? `No debe superar ${max} caracteres.`),
};

export function useValidation<T extends Record<string, unknown>>(
    form: T,
    schema: Partial<Record<keyof T, Rule<unknown>[]>>,
): {
    errors: Record<string, string>;
    validate: () => boolean;
    validateField: (field: keyof T) => boolean;
    setServerErrors: (error: unknown) => boolean;
    clear: () => void;
    hasErrors: ComputedRef<boolean>;
} {
    const errors = reactive<Record<string, string>>({});

    function validateField(field: keyof T): boolean {
        const fieldRules = schema[field] ?? [];

        for (const rule of fieldRules) {
            const result = rule(form[field]);

            if (result !== true) {
                errors[field as string] = result;
                return false;
            }
        }

        delete errors[field as string];
        return true;
    }

    function validate(): boolean {
        return (Object.keys(schema) as (keyof T)[]).map(validateField).every(Boolean);
    }

    function setServerErrors(error: unknown): boolean {
        if (!(error instanceof ApiError) || !error.isValidation) {
            return false;
        }

        const serverErrors: ValidationErrors = error.errors;

        for (const [field, messages] of Object.entries(serverErrors)) {
            if (messages[0]) {
                errors[field] = messages[0];
            }
        }

        return true;
    }

    function clear(): void {
        for (const key of Object.keys(errors)) {
            delete errors[key];
        }
    }

    return {
        errors,
        validate,
        validateField,
        setServerErrors,
        clear,
        hasErrors: computed(() => Object.keys(errors).length > 0),
    };
}
