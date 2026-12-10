import { ref, shallowRef, type Ref, type ShallowRef } from 'vue';
import { errorMessage } from '@/services/http';

export function useAsync<T, A extends unknown[]>(
    fn: (...args: A) => Promise<T>,
): {
    data: ShallowRef<T | null>;
    loading: Ref<boolean>;
    error: Ref<string | null>;
    run: (...args: A) => Promise<T | null>;
} {
    const data = shallowRef<T | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);
    let callId = 0;

    async function run(...args: A): Promise<T | null> {
        const current = ++callId;
        loading.value = true;
        error.value = null;

        try {
            const result = await fn(...args);

            if (current === callId) {
                data.value = result;
            }

            return result;
        } catch (caught) {
            if (current === callId) {
                error.value = errorMessage(caught);
            }

            return null;
        } finally {
            if (current === callId) {
                loading.value = false;
            }
        }
    }

    return { data, loading, error, run };
}
