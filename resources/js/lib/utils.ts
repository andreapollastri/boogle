import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function initials(name: string | null | undefined): string {
    const parts = (name ?? '').trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) return '?';
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();

    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
}

export function plural(count: number, singular: string, pluralForm?: string): string {
    return `${count.toLocaleString()} ${count === 1 ? singular : (pluralForm ?? `${singular}s`)}`;
}

export function hostOf(url: string | null | undefined): string | null {
    if (!url) return null;

    try {
        return new URL(url).host;
    } catch {
        return url;
    }
}

export function shortClass(name: string | null | undefined): string {
    if (!name) return 'Exception';
    const parts = name.split('\\');

    return parts[parts.length - 1] || name;
}

export function namespaceOf(name: string | null | undefined): string | null {
    if (!name || !name.includes('\\')) return null;

    return name.slice(0, name.lastIndexOf('\\'));
}

export async function copyText(text: string): Promise<void> {
    if (navigator.clipboard?.writeText && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return;
    }

    // Plain-HTTP installs have no async clipboard API.
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    area.remove();
}

export function isTyping(event: KeyboardEvent): boolean {
    const el = event.target;

    return el instanceof HTMLElement && (el.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName));
}
