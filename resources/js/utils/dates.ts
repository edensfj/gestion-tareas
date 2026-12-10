const dateFormatter = new Intl.DateTimeFormat('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
const dateTimeFormatter = new Intl.DateTimeFormat('es-CO', {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});
const shortFormatter = new Intl.DateTimeFormat('es-CO', { day: 'numeric', month: 'short' });
const relativeFormatter = new Intl.RelativeTimeFormat('es', { numeric: 'auto' });

function parseDate(value: string): Date {
    return /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value);
}

export function formatDate(value: string | null | undefined): string {
    return value ? dateFormatter.format(parseDate(value)) : '—';
}

export function formatShortDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const date = parseDate(value);
    const sameYear = date.getFullYear() === new Date().getFullYear();

    return sameYear ? shortFormatter.format(date).replace('.', '') : formatDate(value);
}

export function formatDateTime(value: string | null | undefined): string {
    return value ? dateTimeFormatter.format(parseDate(value)) : '—';
}

export function daysUntil(value: string): number {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return Math.round((parseDate(value).getTime() - today.getTime()) / 86_400_000);
}

export function relativeDays(value: string | null): string {
    if (!value) {
        return 'Sin fecha';
    }

    return relativeFormatter.format(daysUntil(value), 'day');
}

export function todayIso(): string {
    const now = new Date();
    const offset = now.getTimezoneOffset() * 60_000;

    return new Date(now.getTime() - offset).toISOString().slice(0, 10);
}

export function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}
