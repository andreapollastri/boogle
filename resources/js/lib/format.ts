/**
 * Dates arrive as ISO strings in UTC and are shown in the browser's own time zone.
 */

const locale = typeof navigator !== 'undefined' ? navigator.language || 'en' : 'en';

const dateTime = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const dateOnly = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric' });
const dayShort = new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short' });
const timeOnly = new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' });
const relative = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });

const units: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 365 * 24 * 3600],
    ['month', 30 * 24 * 3600],
    ['week', 7 * 24 * 3600],
    ['day', 24 * 3600],
    ['hour', 3600],
    ['minute', 60],
];

export function formatDateTime(iso: string | null | undefined): string {
    return iso ? dateTime.format(new Date(iso)) : '—';
}

export function formatDate(iso: string | null | undefined): string {
    return iso ? dateOnly.format(new Date(iso)) : '—';
}

export function formatTime(iso: string | null | undefined): string {
    return iso ? timeOnly.format(new Date(iso)) : '—';
}

/** A calendar day (YYYY-MM-DD, no time zone) as "Mon 3 Dec". */
export function formatDay(day: string): string {
    const [y, m, d] = day.split('-').map(Number);

    return dayShort.format(new Date(y, m - 1, d));
}

export function timeAgo(iso: string | null | undefined, now: number = Date.now()): string {
    if (!iso) return '—';
    const seconds = Math.round((new Date(iso).getTime() - now) / 1000);

    if (Math.abs(seconds) < 45) return 'just now';

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size || unit === 'minute') {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

/** "4m", "3h", "2d": for tight columns. */
export function timeAgoShort(iso: string | null | undefined, now: number = Date.now()): string {
    if (!iso) return '—';
    const seconds = Math.max(0, Math.round((now - new Date(iso).getTime()) / 1000));

    if (seconds < 60) return 'now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)}m`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)}h`;
    if (seconds < 86400 * 30) return `${Math.floor(seconds / 86400)}d`;
    if (seconds < 86400 * 365) return `${Math.floor(seconds / (86400 * 30))}mo`;

    return `${Math.floor(seconds / (86400 * 365))}y`;
}

export function formatDuration(fromIso: string, toIso?: string | null): string {
    const seconds = Math.max(0, Math.round(((toIso ? new Date(toIso).getTime() : Date.now()) - new Date(fromIso).getTime()) / 1000));
    const days = Math.floor(seconds / 86400);
    const hours = Math.floor((seconds % 86400) / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    if (days > 0) return `${days}d ${hours}h`;
    if (hours > 0) return `${hours}h ${minutes}m`;
    if (minutes > 0) return `${minutes}m`;

    return `${seconds}s`;
}

export function number(value: number | null | undefined): string {
    return value === null || value === undefined ? '—' : value.toLocaleString(locale);
}

export function percent(value: number | null | undefined, digits = 2): string {
    return value === null || value === undefined ? '—' : `${value.toFixed(digits)}%`;
}
