import { useEventBus } from '@vueuse/core';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { TOKEN_KEY } from '@/services/http';
import type { Task, UserAccessEvent } from '@/types';

export interface TaskBoardEvent {
    action: 'created' | 'updated' | 'status_changed' | 'deleted';
    task: Task;
}

export const taskEvents = useEventBus<TaskBoardEvent>('task-updated');

let echo: Echo<'reverb'> | null = null;
let echoToken: string | null = null;

function client(): Echo<'reverb'> | null {
    const key = import.meta.env.VITE_REVERB_APP_KEY;
    const token = localStorage.getItem(TOKEN_KEY);

    if (!key || !token) {
        return null;
    }

    if (echo !== null && echoToken !== token) {
        disconnectRealtime();
    }

    if (echo === null) {
        (window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher;

        const scheme = import.meta.env.VITE_REVERB_SCHEME ?? 'http';
        const port = Number(import.meta.env.VITE_REVERB_PORT ?? 8080);

        echoToken = token;
        echo = new Echo({
            broadcaster: 'reverb',
            key,
            wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
            wsPort: port,
            wssPort: port,
            forceTLS: scheme === 'https',
            enabledTransports: ['ws', 'wss'],
            authEndpoint: '/api/broadcasting/auth',
            auth: { headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } },
        });
    }

    return echo;
}

function subscribe<T>(channelName: string, eventName: string, handler: (payload: T) => void): () => void {
    const instance = client();

    if (instance === null) {
        return () => undefined;
    }

    instance.private(channelName).listen(eventName, handler);

    return () => instance.leave(channelName);
}

export function subscribeToProject(projectId: number, handler: (event: TaskBoardEvent) => void): () => void {
    return subscribe(`projects.${projectId}`, '.task.updated', handler);
}

export function subscribeToOwnChannel(
    userId: number,
    onAccess: (event: UserAccessEvent) => void,
    onTask: (event: TaskBoardEvent) => void,
): () => void {
    const instance = client();

    if (instance === null) {
        return () => undefined;
    }

    const channelName = `App.Models.User.${userId}`;
    instance.private(channelName).listen('.user.access', onAccess).listen('.task.updated', onTask);

    return () => instance.leave(channelName);
}

export function subscribeToUsers(handler: (event: UserAccessEvent) => void): () => void {
    return subscribe('users', '.user.access', handler);
}

export function disconnectRealtime(): void {
    echo?.disconnect();
    echo = null;
    echoToken = null;
}
