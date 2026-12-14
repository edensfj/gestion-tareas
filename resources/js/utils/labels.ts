import type { DueFilter, ProjectStatus, SelectOption, TaskPriority, TaskStatus, Tone } from '@/types';

export const TASK_STATUSES: readonly TaskStatus[] = ['pendiente', 'en_progreso', 'en_revision', 'completada'] as const;
export const TASK_PRIORITIES: readonly TaskPriority[] = ['critica', 'alta', 'media', 'baja'] as const;

export const statusLabels: Record<TaskStatus, string> = {
    pendiente: 'Pendiente',
    en_progreso: 'En progreso',
    en_revision: 'En revisión',
    completada: 'Completada',
};

export const priorityLabels: Record<TaskPriority, string> = {
    baja: 'Baja',
    media: 'Media',
    alta: 'Alta',
    critica: 'Crítica',
};

export const projectStatusLabels: Record<ProjectStatus, string> = {
    activo: 'Activo',
    archivado: 'Archivado',
};

export const statusTone: Record<TaskStatus, Tone> = {
    pendiente: 'default',
    en_progreso: 'info',
    en_revision: 'warning',
    completada: 'success',
};

export const priorityTone: Record<TaskPriority, Tone> = {
    baja: 'info',
    media: 'warning',
    alta: 'error',
    critica: 'error',
};

export const projectStatusTone: Record<ProjectStatus, Tone> = {
    activo: 'success',
    archivado: 'default',
};

export const softTone: Record<Tone, string> = {
    default: 'bg-grey-500/16 text-grey-600 dark:text-grey-300',
    primary: 'bg-primary/16 text-primary-dark dark:text-primary-light',
    secondary: 'bg-secondary/16 text-secondary-dark dark:text-secondary-light',
    info: 'bg-info/16 text-info-dark dark:text-info-light',
    success: 'bg-success/16 text-success-dark dark:text-success-light',
    warning: 'bg-warning/16 text-warning-dark dark:text-warning-light',
    error: 'bg-error/16 text-error-dark dark:text-error-light',
};

export const filledTone: Record<Tone, string> = {
    default: 'bg-grey-800 text-white dark:bg-white dark:text-grey-800',
    primary: 'bg-primary text-white',
    secondary: 'bg-secondary text-white',
    info: 'bg-info text-white',
    success: 'bg-success text-white',
    warning: 'bg-warning text-grey-800',
    error: 'bg-error text-white',
};

export const toneText: Record<Tone, string> = {
    default: 'text-grey-500',
    primary: 'text-primary',
    secondary: 'text-secondary',
    info: 'text-info',
    success: 'text-success',
    warning: 'text-warning',
    error: 'text-error',
};

export const toneHex: Record<Tone, string> = {
    default: '#919EAB',
    primary: '#DC143C',
    secondary: '#8E33FF',
    info: '#00B8D9',
    success: '#22C55E',
    warning: '#FFAB00',
    error: '#FF5630',
};

export const statusOptions: SelectOption<TaskStatus>[] = TASK_STATUSES.map((value) => ({
    value,
    label: statusLabels[value],
}));

export const priorityOptions: SelectOption<TaskPriority>[] = TASK_PRIORITIES.map((value) => ({
    value,
    label: priorityLabels[value],
}));

export const dueOptions: SelectOption<DueFilter>[] = [
    { value: 'today', label: 'Vencen hoy' },
    { value: 'overdue', label: 'Vencidas' },
];

export const projectStatusOptions: SelectOption<ProjectStatus>[] = (['activo', 'archivado'] as const).map((value) => ({
    value,
    label: projectStatusLabels[value],
}));

export function taskKey(projectName: string | undefined, taskId: number): string {
    const code = (projectName ?? 'TK')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .split(/\s+/)
        .filter((word) => word.length > 2)
        .slice(0, 2)
        .map((word) => word.charAt(0).toUpperCase())
        .join('');

    return `${code || 'TK'}-${taskId}`;
}
