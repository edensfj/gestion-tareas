import { onBeforeUnmount, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { subscribeToOwnChannel, taskEvents } from '@/services/echo';
import { useAuthStore } from '@/stores/auth';
import { useLookupStore } from '@/stores/lookups';
import { useNotificationStore } from '@/stores/notifications';
import type { UserAccessEvent } from '@/types';

export function useAccessWatcher() {
    const auth = useAuthStore();
    const lookups = useLookupStore();
    const notify = useNotificationStore();
    const router = useRouter();
    const version = ref(0);
    let unsubscribe: () => void = () => undefined;

    function handle(event: UserAccessEvent): void {
        if (event.user.is_active === false) {
            auth.clear();
            lookups.reset();
            void router.replace({ name: 'login', query: { reason: 'disabled' } });
            return;
        }

        const previousRole = auth.user?.role;
        auth.setUser(event.user);

        if (previousRole !== event.user.role) {
            lookups.reset();
            void lookups.load().catch(() => undefined);
            version.value++;
            notify.info(
                event.user.role === 'admin'
                    ? 'Ahora tienes permisos de administrador.'
                    : 'Tus permisos cambiaron: ahora tienes rol de miembro.',
            );
        }
    }

    watch(
        () => auth.user?.id,
        (userId) => {
            unsubscribe();
            unsubscribe = userId
                ? subscribeToOwnChannel(userId, handle, (event) => taskEvents.emit(event))
                : () => undefined;
        },
        { immediate: true },
    );

    onBeforeUnmount(() => unsubscribe());

    return { version };
}
